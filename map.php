<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>خريطة المدينة | smart city </title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Leaflet -->
    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          crossorigin="">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Tahoma, sans-serif;
        }

        body {
            background: #06111d;
            color: #fff;
            min-height: 100vh;
        }

        /* ================= SIDEBAR ================= */

        .sidebar {
            position: fixed;
            top: 0;
            right: 0;
            left: auto;
            width: 245px;
            height: 100vh;
            background: #071521;
            border-left: 1px solid rgba(53,217,255,.18);
            border-right: none;
            padding: 25px 15px;
            z-index: 1000;
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 55px;
            height: 55px;
            margin: auto;
            border-radius: 16px;
            background: linear-gradient(135deg, #35d9ff, #1677ff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            box-shadow: 0 0 25px rgba(53,217,255,.3);
        }

        .logo h2 {
            margin-top: 10px;
            font-size: 20px;
        }

        .logo span {
            color: #35d9ff;
        }

        .menu-title {
            color: #718394;
            font-size: 12px;
            margin: 20px 10px 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 15px;
            margin-bottom: 6px;
            color: #b9c7d4;
            text-decoration: none;
            border-radius: 12px;
            transition: .3s;
        }

        .sidebar a i {
            width: 22px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(53,217,255,.12);
            color: #35d9ff;
        }

        /* ================= MAIN ================= */

        .main {
            margin-left: 0;
            margin-right: 245px;
            min-height: 100vh;
        }

        .topbar {
            height: 75px;
            padding: 0 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(7,21,33,.9);
            border-bottom: 1px solid rgba(53,217,255,.12);
            position: sticky;
            top: 0;
            z-index: 900;
            backdrop-filter: blur(15px);
        }

        .topbar h2 {
            font-size: 22px;
        }

        .topbar h2 span {
            color: #35d9ff;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .icon-btn {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            border: 1px solid rgba(53,217,255,.18);
            background: #0b1b2a;
            color: #35d9ff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 12px;
            background: #0b1b2a;
            border-radius: 12px;
        }

        .profile i {
            color: #35d9ff;
        }

        /* ================= CONTENT ================= */

        .content {
            padding: 30px;
        }

        .map-header {
            margin-bottom: 20px;
        }

        .map-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .map-header h1 span {
            color: #35d9ff;
        }

        .map-header p {
            color: #8fa2b3;
            line-height: 1.8;
        }

        /* ================= MAP ================= */

        .map-wrapper {
            position: relative;
            height: calc(100vh - 190px);
            min-height: 550px;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(53,217,255,.25);
            box-shadow: 0 20px 60px rgba(0,0,0,.45);
        }

        #map {
            width: 100%;
            height: 100%;
        }

        /* ================= MAP SEARCH ================= */

        .map-search {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 500;
            width: 330px;
        }

        .map-search-box {
            display: flex;
            background: rgba(7,21,33,.95);
            border: 1px solid rgba(53,217,255,.3);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,.35);
        }

        .map-search input {
            flex: 1;
            border: none;
            outline: none;
            padding: 14px;
            background: transparent;
            color: #fff;
            font-size: 14px;
        }

        .map-search input::placeholder {
            color: #7f93a5;
        }

        .map-search button {
            width: 55px;
            border: none;
            background: #35d9ff;
            color: #06111d;
            cursor: pointer;
            font-size: 17px;
        }

        /* ================= MAP BUTTONS ================= */

        .map-controls {
            position: absolute;
            bottom: 25px;
            right: 20px;
            z-index: 500;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .map-control-btn {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            border: 1px solid rgba(53,217,255,.3);
            background: rgba(7,21,33,.95);
            color: #35d9ff;
            cursor: pointer;
            font-size: 17px;
            box-shadow: 0 5px 20px rgba(0,0,0,.3);
        }

        .map-control-btn:hover {
            background: #35d9ff;
            color: #06111d;
        }

        /* ================= INFO PANEL ================= */

        .map-info {
            position: absolute;
            left: 20px;
            bottom: 20px;
            z-index: 500;
            width: 280px;
            padding: 20px;
            border-radius: 18px;
            background: rgba(7,21,33,.94);
            border: 1px solid rgba(53,217,255,.25);
            box-shadow: 0 10px 35px rgba(0,0,0,.4);
        }

        .map-info h3 {
            color: #35d9ff;
            margin-bottom: 15px;
        }

        .map-info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #c3d0db;
            margin-bottom: 12px;
            font-size: 13px;
        }

        .map-info-item i {
            color: #35d9ff;
            width: 20px;
        }

        /* ================= LEAFLET ================= */

        .leaflet-popup-content-wrapper,
        .leaflet-popup-tip {
            background: #071521;
            color: #fff;
        }

        .leaflet-popup-content {
            font-family: Arial, Tahoma, sans-serif;
            line-height: 1.8;
        }

        .popup-title {
            color: #35d9ff;
            font-weight: bold;
            font-size: 16px;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 800px) {

            .sidebar {
                width: 210px;
                right: 0;
                left: auto;
            }

            .main {
                margin-left: 0;
                margin-right: 210px;
            }

            .content {
                padding: 20px;
            }

            .map-search {
                width: 280px;
            }
        }

        @media (max-width: 600px) {

            .sidebar {
                display: none;
            }

            .main {
                margin-left: 0;
                margin-right: 0;
            }

            .content {
                padding: 15px;
            }

            .map-wrapper {
                min-height: 500px;
                height: calc(100vh - 180px);
            }

            .map-search {
                right: 15px;
                left: 15px;
                width: auto;
            }

            .map-info {
                display: none;
            }

            .topbar {
                padding: 0 15px;
            }

            .profile {
                display: none;
            }
        }

    </style>

</head>

<body>

<!-- ================= SIDEBAR ================= -->

<aside class="sidebar">

    <div class="logo">

        <div class="logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <h2>SMART <span>CITY</span></h2>

    </div>

    <div class="menu-title">القائمة الرئيسية</div>

    <a href="index.php">
        <i class="fa-solid fa-house"></i>
        الرئيسية
    </a>

    <a href="residential.php">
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
        <i class="fa-solid fa-triangle-exclamation"></i>
        الأمن والطوارئ
    </a>

    <a href="city-center.php">
        <i class="fa-solid fa-landmark"></i>
        مركز المدينة
    </a>

    <div class="menu-title">الخدمات</div>

    <a href="map.php" class="active">
        <i class="fa-solid fa-map"></i>
        خريطة المدينة
    </a>

    <div class="menu-title">الحساب</div>

    <a href="notifications.php">
        <i class="fa-solid fa-bell"></i>
        الإشعارات
    </a>

    <a href="profile.php">
        <i class="fa-solid fa-user"></i>
        الملف الشخصي
    </a>

    <a href="settings.php">
        <i class="fa-solid fa-gear"></i>
        الإعدادات
    </a>

    <a href="logout.php">
        <i class="fa-solid fa-right-from-bracket"></i>
        تسجيل الخروج
    </a>

</aside>


<!-- ================= MAIN ================= -->

<main class="main">

    <header class="topbar">

        <h2>
            <span>خريطة المدينة</span>
            | المدينة الذكية
        </h2>

        <div class="top-actions">

            <div class="icon-btn"
                 onclick="location.href='notifications.php'">

                <i class="fa-solid fa-bell"></i>

            </div>

            <div class="profile">

                <i class="fa-solid fa-user"></i>

                <span>المواطن</span>

            </div>

        </div>

    </header>


    <div class="content">

        <div class="map-header">

            <h1>
                <span>خريطة smart city</span>
            </h1>

            <p>
                استكشف المواقع والخدمات والمناطق المختلفة
                على خريطة تفاعلية حقيقية.
            </p>

        </div>


        <div class="map-wrapper">

            <div id="map"></div>


            <!-- SEARCH -->

            <div class="map-search">

                <div class="map-search-box">

                    <input
                        type="text"
                        id="searchInput"
                        placeholder="ابحث عن مدينة أو مكان..."
                    >

                    <button onclick="searchLocation()">

                        <i class="fa-solid fa-magnifying-glass"></i>

                    </button>

                </div>

            </div>


            <!-- CONTROLS -->

            <div class="map-controls">

                <button
                    class="map-control-btn"
                    onclick="goToCity()"
                    title="مركز المدينة">

                    <i class="fa-solid fa-city"></i>

                </button>

                <button
                    class="map-control-btn"
                    onclick="findMyLocation()"
                    title="موقعي الحالي">

                    <i class="fa-solid fa-location-crosshairs"></i>

                </button>

            </div>



    </div>


    <footer>


    </footer>

</main>


<!-- Leaflet JavaScript -->

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    crossorigin="">
</script>


<script>

    /* ================= MAP ================= */

    const cityLat = 31.9038;
    const cityLng = 35.2034;

    const map = L.map('map').setView(
        [cityLat, cityLng],
        10
    );


    /* OpenStreetMap */

    L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }
    ).addTo(map);


    /* ================= CITY MARKER ================= */

    const cityMarker = L.marker(
        [cityLat, cityLng]
    ).addTo(map);


    cityMarker.bindPopup(`
        <div class="popup-title">
            المدينة الذكية
        </div>

        <div>
            مركز المدينة
        </div>
    `);


    /* ================= SERVICE MARKERS ================= */

    const services = [

        {
            lat: 31.905,
            lng: 35.202,
            title: "المنطقة السكنية",
            icon: "🏠"
        },

        {
            lat: 31.900,
            lng: 35.210,
            title: "المنطقة الصحية",
            icon: "🏥"
        },

        {
            lat: 31.910,
            lng: 35.215,
            title: "منطقة التعليم",
            icon: "🏫"
        },

        {
            lat: 31.898,
            lng: 35.195,
            title: "المنطقة التجارية",
            icon: "🛍️"
        },

        {
            lat: 31.915,
            lng: 35.208,
            title: "مركز المدينة",
            icon: "🏙️"
        }

    ];


    services.forEach(function(service) {

        const marker = L.marker([
            service.lat,
            service.lng
        ]).addTo(map);

        marker.bindPopup(`
            <div class="popup-title">
                ${service.icon} ${service.title}
            </div>

            <div>
                اضغط على الخريطة لاستكشاف الموقع
            </div>
        `);

    });


    /* ================= GO TO CITY ================= */

    function goToCity() {

        map.setView(
            [cityLat, cityLng],
            14
        );

        cityMarker.openPopup();

    }


    /* ================= MY LOCATION ================= */

    function findMyLocation() {

        map.locate({
            setView: true,
            maxZoom: 16
        });

    }


    map.on(
        'locationfound',
        function(e) {

            L.marker(e.latlng)
                .addTo(map)
                .bindPopup(
                    "📍 موقعك الحالي"
                )
                .openPopup();

        }
    );


    map.on(
        'locationerror',
        function() {

            alert(
                "لم نتمكن من الوصول إلى موقعك. تأكدي من السماح للموقع في المتصفح."
            );

        }
    );


    /* ================= SEARCH ================= */

    function searchLocation() {

        const query =
            document.getElementById(
                "searchInput"
            ).value.trim();


        if (query === "") {

            alert(
                "اكتبي اسم المكان أولاً."
            );

            return;

        }


        /*
         * البحث باستخدام Nominatim
         * OpenStreetMap
         */

        fetch(
            "https://nominatim.openstreetmap.org/search?format=json&limit=1&q="
            + encodeURIComponent(query)
        )

        .then(function(response) {

            return response.json();

        })

        .then(function(data) {

            if (data.length === 0) {

                alert(
                    "لم يتم العثور على المكان."
                );

                return;

            }


            const lat =
                parseFloat(data[0].lat);

            const lon =
                parseFloat(data[0].lon);


            map.setView(
                [lat, lon],
                15
            );


            L.marker([lat, lon])
                .addTo(map)
                .bindPopup(
                    "<b>" +
                    data[0].display_name +
                    "</b>"
                )
                .openPopup();

        })

        .catch(function() {

            alert(
                "حدث خطأ أثناء البحث."
            );

        });

    }


    /* ================= ENTER SEARCH ================= */

    document
        .getElementById("searchInput")
        .addEventListener(
            "keydown",
            function(event) {

                if (event.key === "Enter") {

                    searchLocation();

                }

            }
        );

</script>

</body>
</html>