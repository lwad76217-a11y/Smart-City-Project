<?php
// Smart City - Neighborhood News
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>أخبار الحي | المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at 80% 10%, rgba(0,210,255,.08), transparent 30%),
                radial-gradient(circle at 20% 80%, rgba(0,255,170,.04), transparent 30%),
                #020b14;
            color: #fff;
            min-height: 100vh;
        }

        /* ================= SIDEBAR ================= */

        .sidebar {
            position: fixed;
            top: 0;
            left: auto; right: 0;
            width: 250px;
            height: 100vh;
            background: linear-gradient(180deg,#041522,#020b14);
            border-left: 1px solid rgba(53,217,255,.15);
            box-shadow: 10px 0 35px rgba(0,0,0,.35);
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-logo {
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }

        .sidebar-logo i {
            color: #35d9ff;
            font-size: 28px;
            filter: drop-shadow(0 0 10px rgba(53,217,255,.5));
        }

        .sidebar-logo span {
            font-size: 19px;
            font-weight: 800;
        }

        .sidebar-menu {
            padding: 18px 12px;
        }

        .menu-title {
            color: #607989;
            font-size: 10px;
            margin: 13px 10px;
            letter-spacing: 1px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            margin-bottom: 5px;
            border-radius: 12px;
            color: #a9bac7;
            text-decoration: none;
            font-size: 13px;
            transition: .3s;
        }

        .sidebar-menu a i {
            width: 22px;
            text-align: center;
            font-size: 16px;
        }

        .sidebar-menu a:hover {
            color: #fff;
            background: rgba(53,217,255,.08);
            transform: translateX(4px);
        }

        .sidebar-menu a.active {
            color: #35d9ff;
            background: linear-gradient(
                90deg,
                rgba(53,217,255,.17),
                rgba(53,217,255,.03)
            );
            box-shadow: inset 3px 0 0 #35d9ff;
        }

        /* ================= MAIN ================= */

        .main {
            margin-right: 250px;
            min-height: 100vh;
        }

        /* ================= TOPBAR ================= */

        .topbar {
            height: 78px;
            padding: 0 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(2,12,22,.82);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255,255,255,.07);
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: #35d9ff;
            font-size: 23px;
        }

        .page-title h2 {
            font-size: 20px;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-box {
            width: 260px;
            height: 40px;
            border-radius: 22px;
            background: rgba(255,255,255,.045);
            border: 1px solid rgba(53,217,255,.18);
            display: flex;
            align-items: center;
            padding: 0 15px;
            gap: 10px;
        }

        .search-box i {
            color: #35d9ff;
        }

        .search-box input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            color: #fff;
            font-size: 12px;
        }

        .search-box input::placeholder {
            color: #6e8492;
        }

        .top-icon {
            width: 41px;
            height: 41px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.08);
            color: #a9bac7;
            cursor: pointer;
            transition: .3s;
        }

        .top-icon:hover {
            color: #35d9ff;
            border-color: rgba(53,217,255,.4);
        }

        /* ================= HERO ================= */

        .news-hero {
            position: relative;
            min-height: 315px;
            margin: 30px 35px 18px;
            border-radius: 25px;
            overflow: hidden;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,10,18,.94) 0%,
                    rgba(2,10,18,.75) 30%,
                    rgba(2,10,18,.35) 60%,
                    rgba(2,10,18,.05) 100%
                ),
                url("images/news.jpg");

            background-size: cover;
            background-position: center;

            border: 1px solid rgba(53,217,255,.22);
            box-shadow: 0 20px 50px rgba(0,0,0,.42);
        }

        .hero-content {
            position: absolute;
            left: 40px;
            top: 50%;
            transform: translateY(-50%);
            width: 560px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            color: #35d9ff;
            background: rgba(53,217,255,.10);
            border: 1px solid rgba(53,217,255,.28);
            font-size: 12px;
            margin-bottom: 16px;
        }

        .hero-content h1 {
            font-size: 46px;
            line-height: 1.2;
            margin-bottom: 12px;
            font-weight: 900;
        }

        .hero-content h1 span {
            color: #35d9ff;
        }

        .hero-content p {
            color: #c5d3dc;
            font-size: 14px;
            line-height: 1.9;
            max-width: 510px;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-top: 20px;
            padding: 11px 22px;
            border-radius: 22px;
            background: linear-gradient(90deg,#35d9ff,#0878b8);
            color: #02101a;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
            box-shadow: 0 8px 25px rgba(53,217,255,.2);
            transition: .3s;
        }

        .hero-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(53,217,255,.35);
        }

        /* ================= SECTION ================= */

        .section {
            padding: 0 35px 20px;
        }

        .section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .section-head h3 {
            font-size: 19px;
        }

        .section-head p {
            color: #71889b;
            font-size: 11px;
            margin-top: 4px;
        }

        .view-all {
            color: #35d9ff;
            text-decoration: none;
            font-size: 11px;
            cursor: pointer;
        }

        /* ================= STATISTICS ================= */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 15px;
        }

        .stat-card {
            padding: 19px;
            border-radius: 17px;
            background:
                linear-gradient(
                    145deg,
                    rgba(7,32,49,.95),
                    rgba(3,17,28,.95)
                );
            border: 1px solid rgba(53,217,255,.13);
            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(53,217,255,.32);
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(53,217,255,.10);
            color: #35d9ff;
            font-size: 18px;
            margin-bottom: 11px;
        }

        .stat-card h4 {
            color: #8fa6b5;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 25px;
            font-weight: 800;
        }

        .stat-small {
            color: #42e6a4;
            font-size: 9px;
            margin-top: 4px;
        }

        /* ================= CATEGORIES ================= */

        .categories {
            display: grid;
            grid-template-columns: repeat(8,1fr);
            gap: 10px;
        }

        .category {
            padding: 13px 8px;
            text-align: center;
            border-radius: 13px;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
            color: #a9bac7;
            cursor: pointer;
            transition: .3s;
        }

        .category i {
            display: block;
            font-size: 18px;
            margin-bottom: 7px;
            color: #35d9ff;
        }

        .category span {
            font-size: 10px;
        }

        .category:hover,
        .category.active {
            color: #fff;
            border-color: rgba(53,217,255,.35);
            background: rgba(53,217,255,.08);
            transform: translateY(-3px);
        }

        /* ================= NEWS AREA ================= */

        .news-layout {
            display: grid;
            grid-template-columns: 1.45fr .8fr;
            gap: 15px;
        }

        .panel {
            padding: 20px;
            border-radius: 18px;
            background:
                linear-gradient(
                    145deg,
                    rgba(7,29,45,.95),
                    rgba(3,15,25,.95)
                );
            border: 1px solid rgba(53,217,255,.11);
        }

        .panel-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .panel-title h4 {
            font-size: 15px;
        }

        /* ================= FEATURED NEWS ================= */

        .featured {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: center;
        }

        .featured-image {
            height: 245px;
            border-radius: 15px;
            overflow: hidden;
            position: relative;
        }

        .featured-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s;
        }

        .featured:hover .featured-image img {
            transform: scale(1.04);
        }

        .featured-tag {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 12px;
            border-radius: 15px;
            background: #ff4757;
            color: #fff;
            font-size: 9px;
            font-weight: bold;
        }

        .featured-info h3 {
            font-size: 22px;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .featured-info p {
            color: #8197a5;
            font-size: 11px;
            line-height: 1.9;
            margin-bottom: 15px;
        }

        .news-meta {
            display: flex;
            gap: 15px;
            color: #6f8594;
            font-size: 9px;
            margin-bottom: 14px;
        }

        .news-meta i {
            color: #35d9ff;
            margin-left: 4px;
        }

        .read-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 15px;
            border-radius: 18px;
            background: rgba(53,217,255,.10);
            border: 1px solid rgba(53,217,255,.3);
            color: #35d9ff;
            text-decoration: none;
            font-size: 10px;
            transition: .3s;
        }

        .read-btn:hover {
            background: #35d9ff;
            color: #02101a;
        }

        /* ================= LATEST NEWS ================= */

        .latest-list {
            display: flex;
            flex-direction: column;
        }

        .latest-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 0;
            border-bottom: 1px solid rgba(255,255,255,.06);
        }

        .latest-item:last-child {
            border-bottom: none;
        }

        .latest-image {
            width: 65px;
            height: 55px;
            flex-shrink: 0;
            border-radius: 9px;
            overflow: hidden;
        }

        .latest-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .latest-info {
            flex: 1;
        }

        .latest-info h5 {
            font-size: 11px;
            line-height: 1.5;
            margin-bottom: 5px;
        }

        .latest-info span {
            color: #6d8492;
            font-size: 9px;
        }

        .latest-type {
            padding: 4px 7px;
            border-radius: 10px;
            font-size: 8px;
            white-space: nowrap;
        }

        .type-news {
            color: #35d9ff;
            background: rgba(53,217,255,.08);
        }

        .type-event {
            color: #a879ff;
            background: rgba(168,121,255,.08);
        }

        .type-alert {
            color: #ffd166;
            background: rgba(255,209,102,.08);
        }

        /* ================= EVENTS ================= */

        .events-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 13px;
        }

        .event-card {
            position: relative;
            min-height: 125px;
            padding: 15px;
            border-radius: 15px;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
            transition: .3s;
        }

        .event-card:hover {
            transform: translateY(-4px);
            border-color: rgba(53,217,255,.25);
        }

        .event-date {
            position: absolute;
            top: 12px;
            left: 12px;
            width: 42px;
            height: 47px;
            border-radius: 9px;
            background: linear-gradient(180deg,#35d9ff,#0874af);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #02101a;
            font-weight: 900;
        }

        .event-date strong {
            font-size: 15px;
        }

        .event-date span {
            font-size: 8px;
        }

        .event-card h4 {
            font-size: 12px;
            width: 70%;
            line-height: 1.6;
            margin-bottom: 9px;
        }

        .event-card p {
            color: #71889b;
            font-size: 9px;
            line-height: 1.7;
        }

        .event-card p i {
            color: #35d9ff;
            margin-left: 5px;
        }

        /* ================= ALERTS ================= */

        .alerts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .alert-card {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            border-radius: 14px;
            border: 1px solid;
        }

        .alert-card i {
            font-size: 20px;
        }

        .alert-card h4 {
            font-size: 11px;
            margin-bottom: 4px;
        }

        .alert-card p {
            font-size: 9px;
            color: #8297a4;
        }

        .alert-red {
            background: rgba(255,71,87,.06);
            border-color: rgba(255,71,87,.28);
            color: #ff6472;
        }

        .alert-yellow {
            background: rgba(255,209,102,.06);
            border-color: rgba(255,209,102,.25);
            color: #ffd166;
        }

        /* ================= NEWS CARDS ================= */

        .news-cards {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 14px;
        }

        .news-card {
            border-radius: 16px;
            overflow: hidden;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
            transition: .3s;
        }

        .news-card:hover {
            transform: translateY(-5px);
            border-color: rgba(53,217,255,.28);
        }

        .news-card-image {
            height: 145px;
            overflow: hidden;
        }

        .news-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s;
        }

        .news-card:hover .news-card-image img {
            transform: scale(1.06);
        }

        .news-card-body {
            padding: 15px;
        }

        .news-card-tag {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 10px;
            background: rgba(53,217,255,.08);
            color: #35d9ff;
            font-size: 8px;
            margin-bottom: 8px;
        }

        .news-card-body h4 {
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 7px;
        }

        .news-card-body p {
            color: #71889b;
            font-size: 9px;
            line-height: 1.7;
        }

        /* ================= TOAST ================= */

        .toast {
            position: fixed;
            bottom: 25px;
            right: 25px;
            background: #071c2b;
            border: 1px solid rgba(53,217,255,.3);
            padding: 14px 20px;
            border-radius: 13px;
            box-shadow: 0 15px 40px rgba(0,0,0,.5);
            display: none;
            z-index: 3000;
            font-size: 12px;
        }

        .toast i {
            color: #42e6a4;
            margin-left: 7px;
        }

        /* ================= FOOTER ================= */

        footer {
            margin-top: 15px;
            padding: 23px 35px;
            text-align: center;
            color: #526a79;
            font-size: 10px;
            border-top: 1px solid rgba(255,255,255,.06);
        }

        /* ================= RESPONSIVE ================= */

        @media(max-width:1200px) {

            .categories {
                grid-template-columns: repeat(4,1fr);
            }

            .news-layout {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2,1fr);
            }
        }

        @media(max-width:900px) {

            .news-cards {
                grid-template-columns: repeat(2,1fr);
            }

            .events-grid {
                grid-template-columns: 1fr;
            }

            .alerts {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:750px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-right: 210px;
            }

            .search-box {
                display: none;
            }

            .hero-content {
                width: 70%;
                left: 25px;
            }

            .hero-content h1 {
                font-size: 35px;
            }

            .featured {
                grid-template-columns: 1fr;
            }

            .featured-image {
                height: 210px;
            }
        }

        @media(max-width:600px) {

            .sidebar {
                display: none;
            }

            .main {
                margin-right: 0;
            }

            .topbar {
                padding: 0 18px;
            }

            .news-hero {
                margin: 20px 18px;
                min-height: 390px;
            }

            .hero-content {
                left: 20px;
                width: calc(100% - 40px);
            }

            .hero-content h1 {
                font-size: 30px;
            }

            .section {
                padding: 0 18px 20px;
            }

            .stats-grid,
            .categories,
            .news-cards {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>


<!-- ================= SIDEBAR ================= -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <i class="fa-solid fa-city"></i>

        <h2>
           Smart <span> City</span>
        </h2>

    </div>

    <div class="sidebar-menu">

        <div class="menu-title">القائمة الرئيسية</div>

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>

        <a href="residential.php" class="active">
            <i class="fa-solid fa-building"></i>
            <span>المنطقة السكنية</span>
        </a>

        <a href="healthcare.php">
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
            <i class="fa-solid fa-store"></i>
            <span>المنطقة التجارية</span>
        </a>

        <a href="environmental.php">
            <i class="fa-solid fa-leaf"></i>
            <span>المنطقة البيئية</span>
        </a>

        <a href="emergency.php">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>الأمن والطوارئ</span>
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-city"></i>
            <span>مركز المدينة</span>
        </a>

        <div class="menu-title">الخدمات</div>

        <a href="map.php">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>خريطة المدينة</span>
        </a>

        <a href="notifications.php">
            <i class="fa-solid fa-bell"></i>
            <span>الإشعارات</span>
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

    </div>

</aside>


<!-- ================= MAIN ================= -->

<main class="main">


    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-title">

            <i class="fa-solid fa-newspaper"></i>

            <h2>أخبار الحي</h2>

        </div>


        <div class="top-actions">

            <div class="search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="البحث عن خبر أو إعلان..."
                >

            </div>


            <div
                class="top-icon"
                onclick="showToast('لديك 3 إشعارات جديدة')">

                <i class="fa-solid fa-bell"></i>

            </div>


            <div class="top-icon">

                <i class="fa-solid fa-user"></i>

            </div>

        </div>

    </header>


    <!-- ================= HERO ================= -->

    <section class="news-hero">

        <div class="hero-content">

            <div class="hero-badge">
        </div>

    </section>


    <!-- ================= STATISTICS ================= -->

    <section class="section">

        <div class="stats-grid">


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-newspaper"></i>
                </div>

                <h4>خبر ومنشور</h4>

                <div class="stat-number">48</div>

                <div class="stat-small">
                    <i class="fa-solid fa-arrow-up"></i>
                    تحديث مستمر
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <h4>فعاليات قادمة</h4>

                <div class="stat-number">12</div>

                <div class="stat-small">
                    <i class="fa-solid fa-arrow-up"></i>
                    هذا الشهر
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>

                <h4>إعلان جديد</h4>

                <div class="stat-number">8</div>

                <div class="stat-small">
                    <i class="fa-solid fa-arrow-up"></i>
                    إعلانات مهمة
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <h4>مستفيد من الأخبار</h4>

                <div class="stat-number">1,250</div>

                <div class="stat-small">
                    <i class="fa-solid fa-arrow-up"></i>
                    من سكان الحي
                </div>

            </div>


        </div>

    </section>


    <!-- ================= CATEGORIES ================= -->

    <section class="section">

        <div class="section-head">

            <div>
                <h3>تصنيفات الأخبار</h3>
            </div>

            <span class="view-all">
                عرض الكل
            </span>

        </div>


        <div class="categories">


            <div class="category active" data-category="all">

                <i class="fa-solid fa-border-all"></i>

                <span>الكل</span>

            </div>


            <div class="category" data-category="announcement">

                <i class="fa-solid fa-bullhorn"></i>

                <span>إعلانات عامة</span>

            </div>


            <div class="category" data-category="events">

                <i class="fa-solid fa-calendar-days"></i>

                <span>فعاليات</span>

            </div>


            <div class="category" data-category="projects">

                <i class="fa-solid fa-building"></i>

                <span>مشاريع الحي</span>

            </div>


            <div class="category" data-category="services">

                <i class="fa-solid fa-file-circle-check"></i>

                <span>الخدمات</span>

            </div>


            <div class="category" data-category="alerts">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <span>تنبيهات</span>

            </div>


            <div class="category" data-category="initiatives">

                <i class="fa-solid fa-seedling"></i>

                <span>مبادرات</span>

            </div>


            <div class="category" data-category="residents">

                <i class="fa-solid fa-users"></i>

                <span>أخبار السكان</span>

            </div>


        </div>

    </section>


    <!-- ================= FEATURED + LATEST ================= -->

    <section class="section" id="latestNews">

        <div class="news-layout">


            <!-- FEATURED -->

            <div class="panel">

                <div class="panel-title">

                    <h4>أبرز الأخبار</h4>

                    <span class="view-all">
                        عرض الكل
                    </span>

                </div>


                <div class="featured">


                    <div class="featured-image">

                        <img
                            src="images/news.jpg"
                            alt="أخبار الحي">

                        <span class="featured-tag">
                            إعلان عام
                        </span>

                    </div>


                    <div class="featured-info">

                        <h3>
                            افتتاح الحديقة الجديدة في الحي الشمالي
                        </h3>


                        <p>
                            تعلن بلدية المدينة عن افتتاح الحديقة
                            الجديدة والتي تضم مناطق ترفيهية
                            ومساحات خضراء ومرافق رياضية
                            لخدمة سكان المنطقة.
                        </p>


                        <div class="news-meta">

                            <span>
                                <i class="fa-regular fa-calendar"></i>
                                18 سبتمبر 2026
                            </span>

                            <span>
                                <i class="fa-regular fa-eye"></i>
                                320
                            </span>

                        </div>


                        <a href="#"
                           class="read-btn"
                           onclick="showToast('تم فتح الخبر'); return false;">

                            قراءة المزيد

                            <i class="fa-solid fa-arrow-left"></i>

                        </a>

                    </div>

                </div>

            </div>


            <!-- LATEST -->

            <div class="panel">

                <div class="panel-title">

                    <h4>آخر الأخبار</h4>

                    <span class="view-all">
                        عرض الكل
                    </span>

                </div>


                <div class="latest-list">


                    <div class="latest-item"
                         data-news-category="initiatives">

                        <div class="latest-image">
                            <img src="images/news.jpg" alt="">
                        </div>

                        <div class="latest-info">

                            <h5>
                                حملة تنظيف الحي السكني
                            </h5>

                            <span>
                                18 سبتمبر 2026
                            </span>

                        </div>

                        <span class="latest-type type-news">
                            مبادرة
                        </span>

                    </div>


                    <div class="latest-item"
                         data-news-category="services">

                        <div class="latest-image">
                            <img src="images/water.jpg" alt="">
                        </div>

                        <div class="latest-info">

                            <h5>
                                إصلاح شبكة الإنارة في المنطقة
                            </h5>

                            <span>
                                17 سبتمبر 2026
                            </span>

                        </div>

                        <span class="latest-type type-news">
                            مشروع
                        </span>

                    </div>


                    <div class="latest-item"
                         data-news-category="alerts">

                        <div class="latest-image">
                            <img src="images/transportation.jpg" alt="">
                        </div>

                        <div class="latest-info">

                            <h5>
                                إغلاق مؤقت لأحد الطرق
                            </h5>

                            <span>
                                17 سبتمبر 2026
                            </span>

                        </div>

                        <span class="latest-type type-alert">
                            تنبيه
                        </span>

                    </div>


                    <div class="latest-item"
                         data-news-category="events">

                        <div class="latest-image">
                            <img src="images/residential.jpg" alt="">
                        </div>

                        <div class="latest-info">

                            <h5>
                                دعوة لحضور فعالية اليوم الوطني
                            </h5>

                            <span>
                                16 سبتمبر 2026
                            </span>

                        </div>

                        <span class="latest-type type-event">
                            فعالية
                        </span>

                    </div>


                </div>

            </div>


        </div>

    </section>


    <!-- ================= EVENTS ================= -->

    <section class="section">

        <div class="section-head">

            <div>

                <h3>الفعاليات القادمة</h3>

                <p>
                    شارك في فعاليات وأنشطة الحي
                </p>

            </div>

            <span class="view-all">
                جميع الفعاليات
            </span>

        </div>


        <div class="events-grid">


            <div class="event-card">

                <div class="event-date">

                    <strong>25</strong>

                    <span>سبتمبر</span>

                </div>

                <h4>
                    سوق الحي الأسبوعي
                </h4>

                <p>
                    <i class="fa-regular fa-clock"></i>
                    من 4:00 م إلى 10:00 م
                </p>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    ساحة الحي
                </p>

            </div>


            <div class="event-card">

                <div class="event-date">

                    <strong>28</strong>

                    <span>سبتمبر</span>

                </div>

                <h4>
                    بطولة كرة القدم
                </h4>

                <p>
                    <i class="fa-regular fa-clock"></i>
                    الساعة 5:00 م
                </p>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    الملعب الرئيسي
                </p>

            </div>


            <div class="event-card">

                <div class="event-date">

                    <strong>02</strong>

                    <span>أكتوبر</span>

                </div>

                <h4>
                    ورشة عمل للأسر
                </h4>

                <p>
                    <i class="fa-regular fa-clock"></i>
                    الساعة 10:00 ص
                </p>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    مركز الحي
                </p>

            </div>


        </div>

    </section>


    <!-- ================= ALERTS ================= -->

    <section class="section">

        <div class="section-head">

            <div>

                <h3>تنبيهات مهمة</h3>

                <p>
                    أهم التنبيهات الحالية في المنطقة
                </p>

            </div>

        </div>


        <div class="alerts">


            <div class="alert-card alert-red">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <div>

                    <h4>
                        إغلاق مؤقت لطريق الحي الشمالي
                    </h4>

                    <p>
                        من 22 - 23 سبتمبر 2026
                    </p>

                </div>

            </div>


            <div class="alert-card alert-yellow">

                <i class="fa-solid fa-droplet"></i>

                <div>

                    <h4>
                        انقطاع مؤقت للمياه في بعض المناطق
                    </h4>

                    <p>
                        يوم 18 سبتمبر 2026
                    </p>

                </div>

            </div>


        </div>

    </section>


    <!-- ================= MORE NEWS ================= -->

    <section class="section">

        <div class="section-head">

            <div>

                <h3>أخبار ومبادرات الحي</h3>

                <p>
                    آخر المستجدات والمبادرات المجتمعية
                </p>

            </div>

            <span class="view-all">
                عرض الكل
            </span>

        </div>


        <div class="news-cards">


            <div class="news-card"
                 data-news-title="حملة تشجير الحي">

                <div class="news-card-image">

                    <img
                        src="images/environmental.jpg"
                        alt="حملة تشجير">

                </div>

                <div class="news-card-body">

                    <span class="news-card-tag">
                        مبادرة
                    </span>

                    <h4>
                        حملة تشجير وتحسين المساحات الخضراء
                    </h4>

                    <p>
                        مبادرة مجتمعية تهدف إلى زيادة
                        المساحات الخضراء وتحسين البيئة.
                    </p>

                </div>

            </div>


            <div class="news-card"
                 data-news-title="تطوير مرافق الحي">

                <div class="news-card-image">

                    <img
                        src="images/residential.jpg"
                        alt="مرافق الحي">

                </div>

                <div class="news-card-body">

                    <span class="news-card-tag">
                        مشروع
                    </span>

                    <h4>
                        تطوير مرافق وخدمات المنطقة السكنية
                    </h4>

                    <p>
                        العمل على تحسين الخدمات والمرافق
                        العامة لخدمة السكان.
                    </p>

                </div>

            </div>


            <div class="news-card"
                 data-news-title="حملة توعية السكان">

                <div class="news-card-image">

                    <img
                        src="images/waste.jpg"
                        alt="التوعية">

                </div>

                <div class="news-card-body">

                    <span class="news-card-tag">
                        توعية
                    </span>

                    <h4>
                        حملة توعية للحفاظ على نظافة الحي
                    </h4>

                    <p>
                        نشر الوعي بأهمية المحافظة على
                        نظافة البيئة والمرافق العامة.
                    </p>

                </div>

            </div>


        </div>

    </section>


    <!-- ================= FOOTER ================= -->

    <footer>

        © 2026 المدينة الذكية - جميع الحقوق محفوظة

    </footer>


</main>


<!-- ================= TOAST ================= -->

<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastMessage">
        تم تنفيذ العملية
    </span>

</div>


<script>

    /* =========================
       TOAST
    ========================= */

    function showToast(message) {

        const toast =
            document.getElementById("toast");

        const toastMessage =
            document.getElementById("toastMessage");

        toastMessage.textContent = message;

        toast.style.display = "block";

        setTimeout(function () {

            toast.style.display = "none";

        }, 2500);
    }


    /* =========================
       SEARCH
    ========================= */

    const searchInput =
        document.getElementById("searchInput");

    searchInput.addEventListener("input", function () {

        const value =
            this.value.trim().toLowerCase();

        const latestItems =
            document.querySelectorAll(".latest-item");

        const newsCards =
            document.querySelectorAll(".news-card");


        latestItems.forEach(function(item) {

            const text =
                item.innerText.toLowerCase();

            item.style.display =
                text.includes(value) ? "" : "none";

        });


        newsCards.forEach(function(card) {

            const text =
                card.innerText.toLowerCase();

            card.style.display =
                text.includes(value) ? "" : "none";

        });

    });


    /* =========================
       CATEGORIES
    ========================= */

    const categories =
        document.querySelectorAll(".category");

    const latestItems =
        document.querySelectorAll(".latest-item");


    categories.forEach(function(category) {

        category.addEventListener("click", function() {

            categories.forEach(function(item) {
                item.classList.remove("active");
            });

            this.classList.add("active");

            const selected =
                this.getAttribute("data-category");


            latestItems.forEach(function(item) {

                const itemCategory =
                    item.getAttribute("data-news-category");


                if (selected === "all" ||
                    selected === itemCategory) {

                    item.style.display = "";

                } else {

                    item.style.display = "none";

                }

            });

        });

    });

</script>


</body>
</html>