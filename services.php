<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>خدمات المدينة | المدينة الذكية</title>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box
}

body{
    font-family:Tahoma,Arial,sans-serif;
    color:#fff;
    min-height:100vh;

    background:
      radial-gradient(
        circle at 10% 15%,
        rgba(53,217,255,.13),
        transparent 28%
      ),
      radial-gradient(
        circle at 90% 75%,
        rgba(0,140,255,.10),
        transparent 30%
      ),
      #06111d;
}

a{
    text-decoration:none;
    color:inherit
}


/* =====================================================
   HERO
===================================================== */

.hero{
    position:relative;
    overflow:hidden;
    text-align:center;
    padding:95px 20px 75px
}

.hero:before,
.hero:after{
    content:"";
    position:absolute;
    border-radius:50%;
    filter:blur(80px);
    pointer-events:none
}

.hero:before{
    width:400px;
    height:400px;
    background:rgba(53,217,255,.08);
    top:-180px;
    left:20%
}

.hero:after{
    width:320px;
    height:320px;
    background:rgba(0,140,255,.08);
    right:15%;
    bottom:-170px
}

.hero-content{
    position:relative;
    z-index:1
}

.badge{
    display:inline-flex;
    align-items:center;
    gap:8px;

    padding:9px 17px;
    border-radius:30px;

    color:#5fe3ff;
    background:rgba(53,217,255,.07);
    border:1px solid rgba(53,217,255,.2);

    font-size:12px;
    margin-bottom:22px
}

.hero h1{
    font-size:clamp(38px,6vw,70px);
    margin-bottom:20px;

    background:linear-gradient(90deg,#fff,#35d9ff);

    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent
}

.hero p{
    max-width:780px;
    margin:auto;

    line-height:2;
    color:#9db2c0;
    font-size:16px
}


/* =====================================================
   INTRO
===================================================== */

.intro{
    width:min(1100px,90%);
    margin:-10px auto 55px;

    padding:25px 30px;
    text-align:center;

    border-radius:22px;

    background:rgba(11,31,46,.72);
    border:1px solid rgba(53,217,255,.13);

    color:#8fa6b5;
    line-height:2;
    font-size:13px
}


/* =====================================================
   ZONES
===================================================== */

.zones{
    width:min(1200px,90%);
    margin:0 auto 80px
}

.section-title{
    text-align:center;
    margin-bottom:35px
}

.section-title h2{
    font-size:30px;
    margin-bottom:10px
}

.section-title p{
    color:#7893a2;
    font-size:13px
}


/* =====================================================
   ZONE GRID
===================================================== */

.zone-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:24px
}

.zone-card{
    position:relative;
    overflow:hidden;

    padding:30px;
    border-radius:25px;

    background:
      linear-gradient(
        145deg,
        rgba(14,35,51,.94),
        rgba(6,20,32,.96)
      );

    border:1px solid rgba(53,217,255,.13);

    transition:.35s
}

.zone-card:hover{
    transform:translateY(-7px);

    border-color:rgba(53,217,255,.42);

    box-shadow:
        0 18px 50px rgba(0,0,0,.25),
        0 0 30px rgba(53,217,255,.08)
}

.zone-number{
    position:absolute;
    left:24px;
    top:18px;

    font-size:42px;
    font-weight:bold;

    color:rgba(53,217,255,.06)
}

.zone-head{
    display:flex;
    align-items:center;
    gap:16px;

    margin-bottom:17px
}

.zone-icon{
    width:62px;
    height:62px;

    border-radius:18px;

    display:grid;
    place-items:center;

    color:#35d9ff;
    font-size:25px;

    background:rgba(53,217,255,.08);

    border:1px solid rgba(53,217,255,.2);

    flex-shrink:0
}

.zone-head h3{
    font-size:20px;
    margin-bottom:6px
}

.zone-head span{
    font-size:11px;
    color:#35d9ff
}

.zone-card>p{
    color:#8fa6b5;
    line-height:1.9;

    font-size:13px;

    margin-bottom:20px
}


/* =====================================================
   SERVICES
===================================================== */

.services{
    display:flex;
    flex-wrap:wrap;
    gap:9px
}

.service{
    padding:8px 11px;

    border-radius:10px;

    color:#b9d0dc;
    font-size:11px;

    background:rgba(53,217,255,.055);

    border:1px solid rgba(53,217,255,.10);

    transition:.2s
}

.service:hover{
    color:#35d9ff;
    border-color:rgba(53,217,255,.3)
}


/* =====================================================
   CITY CENTER
===================================================== */

.center-card{
    grid-column:1/-1;

    background:
      linear-gradient(
        145deg,
        rgba(13,42,58,.98),
        rgba(6,20,32,.98)
      );

    border-color:rgba(53,217,255,.25)
}

.center-card .zone-icon{
    box-shadow:0 0 25px rgba(53,217,255,.12)
}


/* =====================================================
   FOOTER
===================================================== */

footer{
    text-align:center;

    padding:30px 20px;

    color:#5d7584;
    font-size:12px;

    border-top:1px solid rgba(53,217,255,.1)
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width:900px){

    .zone-grid{
        grid-template-columns:1fr
    }

}

@media(max-width:600px){

    .hero{
        padding-top:65px
    }

    .hero h1{
        font-size:40px
    }

    .zone-card{
        padding:24px
    }

}

</style>

</head>


<body>


<!-- =====================================================
     HERO
===================================================== -->

<section class="hero">

    <div class="hero-content">

        <div class="badge">

            <i class="fa-solid fa-sparkles"></i>

            منظومة خدمات المدينة الذكية

        </div>


        <h1>
            خدمات المدينة
        </h1>


        <p>

            تعرّف على المناطق الثمانية التي تتكوّن منها المدينة الذكية،
            واكتشف أهم الخدمات التي توفرها كل منطقة لتسهيل حياة السكان
            وتحويل الخدمات اليومية إلى تجربة رقمية متكاملة.

        </p>

    </div>

</section>


<!-- =====================================================
     INTRO
===================================================== -->

<div class="intro">

    <i
        class="fa-solid fa-circle-info"
        style="color:#35d9ff"
    ></i>

    <br>

    تم تصميم المدينة الذكية لتجمع الخدمات السكنية والصحية والتعليمية
    والمرورية والتجارية والبيئية والأمنية في منظومة واحدة مترابطة،
    مع مركز ذكي لإدارة ومتابعة المدينة.

</div>


<!-- =====================================================
     ZONES
===================================================== -->

<section class="zones">


    <div class="section-title">

        <h2>
            اكتشف مناطق المدينة وخدماتها
        </h2>

        <p>
            ثماني مناطق متخصصة تعمل معًا لبناء مدينة أكثر سهولة وتنظيمًا وذكاءً
        </p>

    </div>


    <div class="zone-grid">


        <!-- =================================================
             01 المنطقة السكنية
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                01
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-house"></i>

                </div>

                <div>

                    <h3>
                        المنطقة السكنية
                    </h3>

                    <span>
                        RESIDENTIAL
                    </span>

                </div>

            </div>


            <p>

                منطقة مخصصة لخدمات السكان والمنازل، وتساعد المواطن على
                متابعة احتياجاته السكنية والخدمات اليومية في مكان واحد.

            </p>


            <div class="services">

                <span class="service">
                    🏢 العقارات
                </span>

                <span class="service">
                    💧 المياه
                </span>

                <span class="service">
                    ⚡ الكهرباء
                </span>

                <span class="service">
                    🗑️ النفايات
                </span>

                <span class="service">
                    🔧 الصيانة
                </span>

                <span class="service">
                    📢 أخبار الحي
                </span>

                <span class="service">
                    📋 طلباتي
                </span>

                <span class="service">
                    🗺️ خريطة المنطقة
                </span>

            </div>

        </article>


        <!-- =================================================
             02 المنطقة الصحية
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                02
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-hospital"></i>

                </div>

                <div>

                    <h3>
                        المنطقة الصحية
                    </h3>

                    <span>
                        HEALTHCARE
                    </span>

                </div>

            </div>


            <p>

                تجمع الخدمات الصحية التي تساعد السكان في الوصول إلى
                المرافق الطبية وتنظيم المواعيد والحصول على المساعدة الصحية.

            </p>


            <div class="services">

                <span class="service">
                    🏥 المستشفيات
                </span>

                <span class="service">
                    🩺الصيدليات
                </span>

                <span class="service">
                    👨‍⚕️ الأطباء
                </span>


            </div>

        </article>


        <!-- =================================================
             03 المنطقة التعليمية
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                03
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-school"></i>

                </div>

                <div>

                    <h3>
                        المنطقة التعليمية
                    </h3>

                    <span>
                        EDUCATION
                    </span>

                </div>

            </div>


            <p>

                منطقة تهتم بالخدمات التعليمية وتوفر معلومات ومرافق وخدمات
                تساعد الطلبة وأولياء الأمور والمؤسسات التعليمية.

            </p>


            <div class="services">

                <span class="service">
                    🏫 المدارس
                </span>

                <span class="service">
                    🎓 الجامعات
                </span>

                <span class="service">
                    📝 الكليات
                </span>

                <span class="service">
                    📚 الدورات التدريبه 
                </span>

                <span class="service">
                    🏛️ المكتبات 
                </span>

                <span class="service">
                    🎯المنح والمساعدات 
                </span>

            </div>

        </article>


        <!-- =================================================
             04 النقل والمرور
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                04
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-car"></i>

                </div>

                <div>

                    <h3>
                        النقل والمرور
                    </h3>

                    <span>
                        TRANSPORTATION & TRAFFIC
                    </span>

                </div>

            </div>


            <p>

                تساعد السكان على التنقل بشكل أفضل من خلال متابعة الطرق
                وحركة المرور والمواقف وخدمات النقل والإبلاغ عن الحوادث.

            </p>


            <div class="services">

                <span class="service">
                    🛣️الباصات والمواصلات العامه 
                </span>

                <span class="service">
                    🚦 التكاسي وخطوط السرافيس
                </span>

                <span class="service">
                    🅿️ الازدحام والطرق البديله
                </span>

                <span class="service">
                    🚌 الحواجز والاغلاقات
                </span>

                <span class="service">
                    🚧 المساعده على الطريق
                </span>

                <span class="service">
                    📄 الابلاغ عن مشكله مروريه
                </span>

            </div>

        </article>


        <!-- =================================================
             05 المنطقة التجارية
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                05
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-shop"></i>

                </div>

                <div>

                    <h3>
                        المنطقة التجارية
                    </h3>

                    <span>
                        COMMERCIAL
                    </span>

                </div>

            </div>


            <p>

                مركز للأنشطة التجارية والأعمال، يسهّل الوصول إلى المتاجر
                والشركات والخدمات والمنشآت الموجودة داخل المدينة.

            </p>


            <div class="services">

                <span class="service">
                    🛍️ الملابس 
                </span>

                <span class="service">
                    🏪 الاحذيه 
                </span>

                <span class="service">
                    🏢 الطعام والشراب
                </span>

                <span class="service">
                    🏷️ الادوات المنزليه
                </span>

                <span class="service">
                    📋 الإكسسوارات وشنط 
                </span>

                <span class="service">
                    🔎الادوات الكهرائيه
                </span>


                    <span class="service">
                    🔎سلة المشتريات 
                </span>


                    <span class="service">
                    🔎التوصيل
                </span>

            </div>

        </article>


        <!-- =================================================
             06 المنطقة البيئية
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                06
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-leaf"></i>

                </div>

                <div>

                    <h3>
                        المنطقة البيئية
                    </h3>

                    <span>
                        ENVIRONMENTAL
                    </span>

                </div>

            </div>


            <p>

                تهتم بالحفاظ على البيئة والاستدامة وتحسين جودة الحياة
                من خلال الخدمات البيئية والمبادرات الخضراء.

            </p>


            <div class="services">

                <span class="service">
                    🌳 الحدائق العامه 
              

            </div>

        </article>


        <!-- =================================================
             07 الأمن والطوارئ
        ================================================== -->

        <article class="zone-card">

            <span class="zone-number">
                07
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-shield-halved"></i>

                </div>

                <div>

                    <h3>
                        الأمن والطوارئ
                    </h3>

                    <span>
                        SECURITY & EMERGENCY
                    </span>

                </div>

            </div>


            <p>

                مخصصة للاستجابة للحالات الطارئة ومساعدة السكان في الوصول
                إلى خدمات الأمن والإسعاف والدفاع المدني.

            </p>


            <div class="services">

                <span class="service">
                    👮 الشرطة
                </span>

                <span class="service">
                    🚑 الإسعاف
                </span>

                <span class="service">
                    🚒 الدفاع المدني
                </span>

                <span class="service">
                    🚨 المراقبه الامنيه
                </span>

                <span class="service">
                    🆘 طلب المساعدة
                </span>

                <span class="service">
                    🔔 التنبيهات الأمنية
                </span>

            </div>

        </article>


        <!-- =================================================
             08 مركز المدينة
        ================================================== -->

        <article class="zone-card center-card">

            <span class="zone-number">
                08
            </span>

            <div class="zone-head">

                <div class="zone-icon">

                    <i class="fa-solid fa-city"></i>

                </div>

                <div>

                    <h3>
                        مركز المدينة
                    </h3>

                    <span>
                        CITY CENTER
                    </span>

                </div>

            </div>


            <p>

                المركز الرئيسي للمدينة الذكية، ويجمع أدوات التحكم والخدمات
                العامة التي تربط جميع المناطق وتمنح المواطن تجربة موحدة.

            </p>


            <div class="services">

                <span class="service">
                    🤖 البنوك والصرافات 
                </span>

                <span class="service">
                    🎛️ المطاعم والمقاهي
                </span>

                <span class="service">
                    📊 البلديات والمؤسسات
                </span>

                <span class="service">
                    🔔 دور العباده 
                </span>

                <span class="service">
                    🪪 المعالم والساحات
                </span>

                <span class="service">
                    💳 مواقف السيارات
                </span>


            </div>

        </article>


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