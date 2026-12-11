<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>عن المدينة | المدينة الذكية</title>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>

/* =====================================================
   GENERAL
===================================================== */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html{
    scroll-behavior:smooth;
}

body{
    font-family:Tahoma,Arial,sans-serif;
    color:#fff;
    min-height:100vh;
    overflow-x:hidden;

    background:
        radial-gradient(
            circle at 10% 10%,
            rgba(53,217,255,.14),
            transparent 28%
        ),
        radial-gradient(
            circle at 90% 30%,
            rgba(0,140,255,.10),
            transparent 30%
        ),
        radial-gradient(
            circle at 50% 90%,
            rgba(53,217,255,.06),
            transparent 35%
        ),
        #06111d;
}

a{
    text-decoration:none;
    color:inherit;
}


/* =====================================================
   BACKGROUND EFFECTS
===================================================== */

.background-grid{
    position:fixed;
    inset:0;
    pointer-events:none;
    opacity:.15;

    background-image:
        linear-gradient(
            rgba(53,217,255,.08) 1px,
            transparent 1px
        ),
        linear-gradient(
            90deg,
            rgba(53,217,255,.08) 1px,
            transparent 1px
        );

    background-size:60px 60px;

    mask-image:linear-gradient(
        to bottom,
        black,
        transparent 90%
    );

    z-index:0;
}


/* =====================================================
   HERO
===================================================== */

.about-hero{
    position:relative;
    min-height:620px;

    display:flex;
    align-items:center;
    justify-content:center;

    text-align:center;

    padding:100px 25px 80px;

    overflow:hidden;
}


/* glow */

.about-hero::before{
    content:"";

    position:absolute;

    width:550px;
    height:550px;

    border-radius:50%;

    background:rgba(53,217,255,.09);

    filter:blur(100px);

    top:-260px;
    right:-120px;
}

.about-hero::after{
    content:"";

    position:absolute;

    width:450px;
    height:450px;

    border-radius:50%;

    background:rgba(0,140,255,.08);

    filter:blur(100px);

    bottom:-250px;
    left:-100px;
}


/* city circle */

.city-orbit{
    position:absolute;

    width:500px;
    height:500px;

    border:1px solid rgba(53,217,255,.10);

    border-radius:50%;

    animation:orbit 18s linear infinite;
}

.city-orbit::before{
    content:"";

    position:absolute;

    width:10px;
    height:10px;

    border-radius:50%;

    background:#35d9ff;

    box-shadow:
        0 0 15px #35d9ff,
        0 0 35px #35d9ff;

    top:40px;
    right:80px;
}

@keyframes orbit{

    from{
        transform:rotate(0deg);
    }

    to{
        transform:rotate(360deg);
    }

}


/* hero content */

.hero-content{
    position:relative;
    z-index:2;

    max-width:950px;
}


/* badge */

.hero-badge{
    display:inline-flex;

    align-items:center;
    gap:9px;

    padding:10px 20px;

    border-radius:30px;

    color:#5fe3ff;

    background:rgba(53,217,255,.07);

    border:1px solid rgba(53,217,255,.22);

    font-size:12px;

    margin-bottom:25px;

    box-shadow:
        0 0 25px rgba(53,217,255,.06);
}


/* title */

.hero-content h1{
    font-size:clamp(48px,8vw,92px);

    line-height:1.1;

    margin-bottom:25px;

    background:
        linear-gradient(
            90deg,
            #ffffff 15%,
            #35d9ff 55%,
            #8af0ff 85%
        );

    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;

    text-shadow:
        0 0 35px rgba(53,217,255,.08);
}

.hero-content h1 span{
    display:block;

    font-size:.43em;

    letter-spacing:5px;

    margin-top:12px;

    color:#35d9ff;

    -webkit-text-fill-color:#35d9ff;
}


/* description */

.hero-content p{
    max-width:780px;

    margin:auto;

    color:#9db2c0;

    font-size:16px;

    line-height:2.2;
}


/* =====================================================
   SECTION COMMON
===================================================== */

.section{
    width:min(1150px,90%);

    margin:0 auto 110px;

    position:relative;

    z-index:2;
}

.section-title{
    text-align:center;

    margin-bottom:45px;
}

.section-title .mini{
    color:#35d9ff;

    font-size:11px;

    letter-spacing:2px;

    margin-bottom:12px;

    display:block;
}

.section-title h2{
    font-size:34px;

    margin-bottom:12px;
}

.section-title p{
    color:#7893a2;

    font-size:13px;

    line-height:1.9;
}


/* =====================================================
   INTRO / STORY
===================================================== */

.story{
    display:grid;

    grid-template-columns:1.1fr .9fr;

    gap:30px;

    align-items:stretch;
}


.story-main,
.story-side{
    border-radius:28px;

    background:
        linear-gradient(
            145deg,
            rgba(14,35,51,.95),
            rgba(6,20,32,.97)
        );

    border:1px solid rgba(53,217,255,.13);

    padding:38px;

    position:relative;

    overflow:hidden;
}

.story-main::before{
    content:"";

    position:absolute;

    width:220px;
    height:220px;

    border-radius:50%;

    background:rgba(53,217,255,.07);

    filter:blur(50px);

    left:-100px;
    bottom:-100px;
}

.story-main h3{
    font-size:25px;

    margin-bottom:20px;
}

.story-main h3 i{
    color:#35d9ff;

    margin-left:10px;
}

.story-main p{
    color:#94aab8;

    line-height:2.2;

    font-size:14px;

    margin-bottom:15px;
}

.story-side{
    display:flex;

    flex-direction:column;

    justify-content:center;

    gap:20px;
}

.story-stat{
    display:flex;

    align-items:center;

    gap:16px;

    padding:18px;

    border-radius:18px;

    background:rgba(53,217,255,.045);

    border:1px solid rgba(53,217,255,.08);
}

.story-stat-icon{
    width:50px;
    height:50px;

    border-radius:15px;

    display:grid;
    place-items:center;

    color:#35d9ff;

    background:rgba(53,217,255,.08);

    border:1px solid rgba(53,217,255,.14);
}

.story-stat strong{
    display:block;

    font-size:18px;

    margin-bottom:4px;
}

.story-stat span{
    color:#718a99;

    font-size:11px;
}


/* =====================================================
   VISION / MISSION
===================================================== */

.vision-grid{
    display:grid;

    grid-template-columns:repeat(2,1fr);

    gap:25px;
}

.info-card{
    position:relative;

    padding:35px;

    border-radius:25px;

    background:
        linear-gradient(
            145deg,
            rgba(12,34,49,.95),
            rgba(6,19,31,.97)
        );

    border:1px solid rgba(53,217,255,.12);

    overflow:hidden;

    transition:.35s;
}

.info-card:hover{
    transform:translateY(-7px);

    border-color:rgba(53,217,255,.35);

    box-shadow:
        0 20px 50px rgba(0,0,0,.25),
        0 0 35px rgba(53,217,255,.07);
}

.info-card::after{
    content:"";

    position:absolute;

    width:150px;
    height:150px;

    border-radius:50%;

    background:rgba(53,217,255,.06);

    filter:blur(45px);

    left:-70px;
    bottom:-70px;
}

.info-icon{
    width:65px;
    height:65px;

    border-radius:19px;

    display:grid;
    place-items:center;

    font-size:26px;

    color:#35d9ff;

    background:rgba(53,217,255,.08);

    border:1px solid rgba(53,217,255,.18);

    margin-bottom:22px;
}

.info-card h3{
    font-size:21px;

    margin-bottom:13px;
}

.info-card p{
    color:#8fa6b5;

    line-height:2;

    font-size:13px;
}


/* =====================================================
   HOW IT WORKS
===================================================== */

.flow{
    position:relative;

    display:grid;

    grid-template-columns:repeat(5,1fr);

    gap:15px;
}

.flow::before{
    content:"";

    position:absolute;

    top:50px;

    right:10%;

    left:10%;

    height:1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(53,217,255,.35),
            transparent
        );
}

.flow-item{
    position:relative;

    z-index:2;

    text-align:center;

    padding:22px 12px;

    border-radius:20px;

    background:rgba(8,27,41,.85);

    border:1px solid rgba(53,217,255,.10);

    transition:.3s;
}

.flow-item:hover{
    transform:translateY(-6px);

    border-color:rgba(53,217,255,.3);
}

.flow-icon{
    width:60px;
    height:60px;

    margin:0 auto 15px;

    display:grid;
    place-items:center;

    border-radius:50%;

    color:#35d9ff;

    background:#081c2b;

    border:1px solid rgba(53,217,255,.25);

    box-shadow:
        0 0 25px rgba(53,217,255,.08);
}

.flow-item h4{
    font-size:13px;

    margin-bottom:7px;
}

.flow-item p{
    color:#718a99;

    font-size:10px;

    line-height:1.7;
}


/* =====================================================
   EIGHT ZONES
===================================================== */

.zone-mini-grid{
    display:grid;

    grid-template-columns:repeat(4,1fr);

    gap:15px;
}

.zone-mini{
    padding:25px 18px;

    text-align:center;

    border-radius:21px;

    background:
        linear-gradient(
            145deg,
            rgba(13,35,50,.9),
            rgba(6,20,32,.95)
        );

    border:1px solid rgba(53,217,255,.10);

    transition:.3s;
}

.zone-mini:hover{
    transform:translateY(-6px);

    border-color:rgba(53,217,255,.32);

    box-shadow:
        0 15px 35px rgba(0,0,0,.2);
}

.zone-mini-icon{
    width:55px;
    height:55px;

    display:grid;
    place-items:center;

    margin:0 auto 14px;

    border-radius:16px;

    color:#35d9ff;

    background:rgba(53,217,255,.07);

    border:1px solid rgba(53,217,255,.14);
}

.zone-mini h4{
    font-size:14px;

    margin-bottom:6px;
}

.zone-mini span{
    color:#637c8b;

    font-size:9px;

    letter-spacing:1px;
}


/* =====================================================
   SMART FEATURES
===================================================== */

.smart-panel{
    padding:45px;

    border-radius:30px;

    background:
        linear-gradient(
            135deg,
            rgba(12,42,58,.95),
            rgba(5,20,32,.98)
        );

    border:1px solid rgba(53,217,255,.2);

    position:relative;

    overflow:hidden;
}

.smart-panel::before{
    content:"";

    position:absolute;

    width:400px;
    height:400px;

    border-radius:50%;

    background:rgba(53,217,255,.06);

    filter:blur(80px);

    top:-250px;
    left:-100px;
}

.smart-content{
    position:relative;
    z-index:2;
}

.smart-content h3{
    font-size:27px;

    margin-bottom:12px;
}

.smart-content>p{
    color:#8fa6b5;

    line-height:2;

    font-size:13px;

    max-width:750px;

    margin-bottom:30px;
}

.smart-features{
    display:grid;

    grid-template-columns:repeat(4,1fr);

    gap:15px;
}

.smart-feature{
    padding:22px;

    border-radius:18px;

    background:rgba(2,15,25,.45);

    border:1px solid rgba(53,217,255,.09);

    transition:.3s;
}

.smart-feature:hover{
    background:rgba(53,217,255,.06);

    border-color:rgba(53,217,255,.25);
}

.smart-feature i{
    color:#35d9ff;

    font-size:21px;

    margin-bottom:13px;
}

.smart-feature h4{
    font-size:13px;

    margin-bottom:7px;
}

.smart-feature p{
    color:#6f8998;

    font-size:10px;

    line-height:1.7;
}


/* =====================================================
   CITIZEN JOURNEY
===================================================== */

.journey{
    display:grid;

    grid-template-columns:repeat(4,1fr);

    gap:18px;
}

.journey-card{
    position:relative;

    padding:28px 20px;

    border-radius:23px;

    background:rgba(10,29,43,.85);

    border:1px solid rgba(53,217,255,.10);

    text-align:center;

    transition:.3s;
}

.journey-card:hover{
    transform:translateY(-6px);

    border-color:rgba(53,217,255,.3);
}

.journey-number{
    position:absolute;

    top:12px;
    left:15px;

    font-size:30px;
    font-weight:bold;

    color:rgba(53,217,255,.06);
}

.journey-card i{
    font-size:26px;

    color:#35d9ff;

    margin-bottom:15px;
}

.journey-card h4{
    font-size:14px;

    margin-bottom:8px;
}

.journey-card p{
    color:#708a99;

    font-size:10px;

    line-height:1.8;
}


/* =====================================================
   FUTURE
===================================================== */

.future{
    text-align:center;

    padding:65px 30px;

    border-radius:32px;

    background:
        radial-gradient(
            circle at center,
            rgba(53,217,255,.11),
            transparent 55%
        ),
        rgba(8,27,41,.85);

    border:1px solid rgba(53,217,255,.15);

    position:relative;

    overflow:hidden;
}

.future i{
    font-size:42px;

    color:#35d9ff;

    margin-bottom:20px;

    filter:
        drop-shadow(
            0 0 15px rgba(53,217,255,.4)
        );
}

.future h2{
    font-size:35px;

    margin-bottom:15px;
}

.future p{
    max-width:700px;

    margin:auto;

    color:#8da5b4;

    font-size:13px;

    line-height:2.1;
}


/* =====================================================
   FOOTER
===================================================== */

footer{
    position:relative;

    z-index:2;

    text-align:center;

    padding:35px 20px;

    color:#5d7584;

    font-size:12px;

    border-top:1px solid rgba(53,217,255,.10);
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width:1000px){

    .flow{
        grid-template-columns:repeat(3,1fr);
    }

    .flow::before{
        display:none;
    }

    .zone-mini-grid{
        grid-template-columns:repeat(2,1fr);
    }

    .smart-features{
        grid-template-columns:repeat(2,1fr);
    }

    .journey{
        grid-template-columns:repeat(2,1fr);
    }

}


@media(max-width:750px){

    .about-hero{
        min-height:520px;
    }

    .city-orbit{
        width:330px;
        height:330px;
    }

    .story{
        grid-template-columns:1fr;
    }

    .vision-grid{
        grid-template-columns:1fr;
    }

    .flow{
        grid-template-columns:repeat(2,1fr);
    }

}


@media(max-width:500px){

    .about-hero{
        padding-top:70px;
    }

    .hero-content h1{
        font-size:50px;
    }

    .hero-content p{
        font-size:13px;
    }

    .section-title h2{
        font-size:26px;
    }

    .story-main,
    .story-side{
        padding:25px;
    }

    .zone-mini-grid{
        grid-template-columns:1fr 1fr;
    }

    .smart-panel{
        padding:28px 20px;
    }

    .smart-features{
        grid-template-columns:1fr 1fr;
    }

    .journey{
        grid-template-columns:1fr 1fr;
    }

    .future{
        padding:45px 20px;
    }

    .future h2{
        font-size:27px;
    }

}

</style>

</head>


<body>


<!-- خلفية الشبكة -->

<div class="background-grid"></div>


<!-- =====================================================
     HERO
===================================================== -->

<section class="about-hero">

    <div class="city-orbit"></div>

    <div class="hero-content">

        <div class="hero-badge">

            <i class="fa-solid fa-city"></i>

            SMART CITY • OUR VISION

        </div>


        <h1>

            عن المدينة

            <span>
                مدينة تُفكّر بمستقبلها
            </span>

        </h1>


        <p>

            المدينة الذكية ليست مجرد مجموعة من الخدمات،
            بل منظومة رقمية متكاملة صُممت لتجعل حياة المواطن
            أكثر سهولة، وأكثر سرعة، وأكثر اتصالًا.

            <br>

            هنا تلتقي التكنولوجيا مع احتياجات الإنسان
            لصناعة تجربة حضرية أكثر ذكاءً.

        </p>

    </div>

</section>


<!-- =====================================================
     من نحن
===================================================== -->

<section class="section">

    <div class="section-title">

        <span class="mini">
            WHO WE ARE
        </span>

        <h2>
            أكثر من مجرد مدينة
        </h2>

        <p>
            فكرة تجمع الإنسان والتكنولوجيا والخدمات في منظومة واحدة.
        </p>

    </div>


    <div class="story">


        <div class="story-main">

            <h3>

                <i class="fa-solid fa-lightbulb"></i>

                فكرة المدينة

            </h3>


            <p>

                تم تصميم المدينة الذكية لتكون نموذجًا لمدينة رقمية
                حديثة تجمع مختلف القطاعات والخدمات في منصة واحدة.

            </p>


            <p>

                بدل أن يبحث المواطن عن كل خدمة في مكان مختلف،
                توفر المدينة له نقطة وصول واحدة يستطيع من خلالها
                استكشاف المناطق والخدمات وتقديم الطلبات ومتابعتها
                والحصول على التنبيهات والمعلومات المهمة.

            </p>


            <p>

                الهدف هو بناء تجربة بسيطة وواضحة تجعل التكنولوجيا
                تعمل لخدمة المواطن، وليس العكس.

            </p>

        </div>


        <div class="story-side">


            <div class="story-stat">

                <div class="story-stat-icon">

                    <i class="fa-solid fa-layer-group"></i>

                </div>

                <div>

                    <strong>
                        8
                    </strong>

                    <span>
                        مناطق رئيسية مترابطة
                    </span>

                </div>

            </div>


            <div class="story-stat">

                <div class="story-stat-icon">

                    <i class="fa-solid fa-gears"></i>

                </div>

                <div>

                    <strong>
                        منظومة واحدة
                    </strong>

                    <span>
                        لإدارة الخدمات الرقمية
                    </span>

                </div>

            </div>


            <div class="story-stat">

                <div class="story-stat-icon">

                    <i class="fa-solid fa-user-check"></i>

                </div>

                <div>

                    <strong>
                        المواطن أولًا
                    </strong>

                    <span>
                        تجربة رقمية سهلة ومتكاملة
                    </span>

                </div>

            </div>


        </div>

    </div>

</section>


<!-- =====================================================
     الرؤية والرسالة
===================================================== -->

<section class="section">

    <div class="section-title">

        <span class="mini">
            VISION & MISSION
        </span>

        <h2>
            إلى أين نتجه؟
        </h2>

        <p>
            رؤية واضحة وهدف يضع الإنسان في مركز المدينة.
        </p>

    </div>


    <div class="vision-grid">


        <article class="info-card">

            <div class="info-icon">

                <i class="fa-solid fa-eye"></i>

            </div>

            <h3>
                رؤيتنا
            </h3>

            <p>

                بناء مدينة رقمية متطورة توظف التكنولوجيا والبيانات
                والخدمات الذكية لتحسين جودة الحياة، وتسهيل وصول
                المواطنين إلى الخدمات، وخلق بيئة حضرية أكثر تنظيمًا
                وترابطًا واستدامة.

            </p>

        </article>


        <article class="info-card">

            <div class="info-icon">

                <i class="fa-solid fa-bullseye"></i>

            </div>

            <h3>
                رسالتنا
            </h3>

            <p>

                تقديم تجربة رقمية موحدة تساعد المواطن على الوصول
                إلى الخدمات والمعلومات والطلبات من مكان واحد،
                مع توفير أدوات ذكية تساعد على المتابعة والاستجابة
                وإدارة مختلف جوانب المدينة.

            </p>

        </article>


    </div>

</section>


<!-- =====================================================
     كيف تعمل المدينة؟
===================================================== -->

<section class="section">

    <div class="section-title">

        <span class="mini">
            HOW IT WORKS
        </span>

        <h2>
            كيف تعمل المدينة الذكية؟
        </h2>

        <p>
            رحلة بسيطة تربط المواطن بالخدمة المناسبة.
        </p>

    </div>


    <div class="flow">


        <div class="flow-item">

            <div class="flow-icon">

                <i class="fa-solid fa-user"></i>

            </div>

            <h4>
                المواطن
            </h4>

            <p>
                يدخل إلى حسابه ويستعرض الخدمات.
            </p>

        </div>


        <div class="flow-item">

            <div class="flow-icon">

                <i class="fa-solid fa-magnifying-glass"></i>

            </div>

            <h4>
                اختيار الخدمة
            </h4>

            <p>
                يحدد المنطقة والخدمة التي يحتاجها.
            </p>

        </div>


        <div class="flow-item">

            <div class="flow-icon">

                <i class="fa-solid fa-file-circle-plus"></i>

            </div>

            <h4>
                تقديم الطلب
            </h4>

            <p>
                يرسل الطلب أو البلاغ إلكترونيًا.
            </p>

        </div>


        <div class="flow-item">

            <div class="flow-icon">

                <i class="fa-solid fa-gears"></i>

            </div>

            <h4>
                المعالجة
            </h4>

            <p>
                يتم تحويل الطلب للجهة المختصة.
            </p>

        </div>


        <div class="flow-item">

            <div class="flow-icon">

                <i class="fa-solid fa-bell"></i>

            </div>

            <h4>
                المتابعة
            </h4>

            <p>
                يحصل المواطن على حالة الطلب والتنبيهات.
            </p>

        </div>


    </div>

</section>


<!-- =====================================================
     المناطق الثمانية
===================================================== -->

<section class="section">

    <div class="section-title">

        <span class="mini">
            THE CITY
        </span>

        <h2>
            مدينة من ثماني مناطق
        </h2>

        <p>
            كل منطقة لها دورها، وجميعها تعمل ضمن منظومة واحدة.
        </p>

    </div>


    <div class="zone-mini-grid">


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-house"></i>

            </div>

            <h4>
                المنطقة السكنية
            </h4>

            <span>
                RESIDENTIAL
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-heart-pulse"></i>

            </div>

            <h4>
                المنطقة الصحية
            </h4>

            <span>
                HEALTHCARE
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-graduation-cap"></i>

            </div>

            <h4>
                المنطقة التعليمية
            </h4>

            <span>
                EDUCATION
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-car"></i>

            </div>

            <h4>
                النقل والمرور
            </h4>

            <span>
                TRANSPORTATION
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-shop"></i>

            </div>

            <h4>
                المنطقة التجارية
            </h4>

            <span>
                COMMERCIAL
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-leaf"></i>

            </div>

            <h4>
                المنطقة البيئية
            </h4>

            <span>
                ENVIRONMENTAL
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-shield-halved"></i>

            </div>

            <h4>
                الأمن والطوارئ
            </h4>

            <span>
                SECURITY
            </span>

        </div>


        <div class="zone-mini">

            <div class="zone-mini-icon">

                <i class="fa-solid fa-city"></i>

            </div>

            <h4>
                مركز المدينة
            </h4>

            <span>
                CITY CENTER
            </span>

        </div>


    </div>

</section>


<!-- =====================================================
     ماذا يجعلها ذكية؟
===================================================== -->

<section class="section">

    <div class="smart-panel">

        <div class="smart-content">

            <h3>

                <i
                    class="fa-solid fa-microchip"
                    style="color:#35d9ff;margin-left:10px"
                ></i>

                ماذا يجعل المدينة ذكية؟

            </h3>


            <p>

                الذكاء في المدينة لا يعتمد على تقنية واحدة،
                بل على ترابط مجموعة من الأدوات والخدمات التي
                تعمل معًا لتقديم تجربة رقمية متكاملة للمواطن.

            </p>


            <div class="smart-features">


                <div class="smart-feature">

                    <i class="fa-solid fa-robot"></i>

                    <h4>
                        المساعد الذكي
                    </h4>

                    <p>
                        يساعد المواطن في الوصول إلى الخدمة المناسبة.
                    </p>

                </div>


                <div class="smart-feature">

                    <i class="fa-solid fa-map-location-dot"></i>

                    <h4>
                        الخرائط الذكية
                    </h4>

                    <p>
                        استكشاف المناطق والخدمات والمواقع بسهولة.
                    </p>

                </div>


                <div class="smart-feature">

                    <i class="fa-solid fa-chart-line"></i>

                    <h4>
                        مؤشرات المدينة
                    </h4>

                    <p>
                        عرض معلومات ومؤشرات تساعد على متابعة المدينة.
                    </p>

                </div>


                <div class="smart-feature">

                    <i class="fa-solid fa-bell"></i>

                    <h4>
                        التنبيهات
                    </h4>

                    <p>
                        إيصال التنبيهات والمعلومات المهمة للمواطن.
                    </p>

                </div>


            </div>

        </div>

    </div>

</section>


<!-- =====================================================
     رحلة المواطن
===================================================== -->

<section class="section">

    <div class="section-title">

        <span class="mini">
            CITIZEN EXPERIENCE
        </span>

        <h2>
            تجربة المواطن
        </h2>

        <p>
            من أول دخول إلى المنصة حتى إتمام الخدمة.
        </p>

    </div>


    <div class="journey">


        <div class="journey-card">

            <span class="journey-number">
                01
            </span>

            <i class="fa-solid fa-right-to-bracket"></i>

            <h4>
                الدخول
            </h4>

            <p>
                تسجيل الدخول إلى الحساب الشخصي.
            </p>

        </div>


        <div class="journey-card">

            <span class="journey-number">
                02
            </span>

            <i class="fa-solid fa-compass"></i>

            <h4>
                الاستكشاف
            </h4>

            <p>
                استكشاف المناطق والخدمات المتاحة.
            </p>

        </div>


        <div class="journey-card">

            <span class="journey-number">
                03
            </span>

            <i class="fa-solid fa-paper-plane"></i>

            <h4>
                الطلب
            </h4>

            <p>
                تقديم الطلب أو البلاغ إلكترونيًا.
            </p>

        </div>


        <div class="journey-card">

            <span class="journey-number">
                04
            </span>

            <i class="fa-solid fa-circle-check"></i>

            <h4>
                الإنجاز
            </h4>

            <p>
                متابعة الطلب حتى إتمام الخدمة.
            </p>

        </div>


    </div>

</section>


<!-- =====================================================
     المستقبل
===================================================== -->

<section class="section">

    <div class="future">

        <i class="fa-solid fa-rocket"></i>

        <h2>
            المدينة اليوم... ومستقبلها غدًا
        </h2>

        <p>

            هذه المدينة صُممت لتكون قابلة للتطور.
            ومع إضافة خدمات جديدة وتقنيات أكثر ذكاءً،
            يمكن للمنظومة أن تتوسع لتصبح تجربة رقمية
            متكاملة تغطي المزيد من احتياجات المجتمع.

            <br><br>

            <strong style="color:#35d9ff">
                لأن المدينة الذكية تبدأ من احتياجات الإنسان.
            </strong>

        </p>

    </div>

</section>


<!-- =====================================================
     FOOTER
===================================================== -->

<footer>

    © 2026 المدينة الذكية — جميع الحقوق محفوظة

</footer>


</body>

</html>