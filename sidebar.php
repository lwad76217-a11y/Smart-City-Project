<?php
/* القائمة الجانبية المشتركة لجميع صفحات المدينة الذكية */
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isLoggedIn = isset($_SESSION['user_id']);
?>

<button id="sidebarToggle" class="sidebar-toggle" type="button" aria-label="إظهار أو إخفاء القائمة الجانبية">
    <i class="fa-solid fa-bars"></i>
</button>

<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon"><i class="fa-solid fa-city"></i></div>
        <div class="sidebar-logo-text">
            <h1>SMART CITY</h1>
            <span>A Better Tomorrow</span>
        </div>
    </div>

    <div class="sidebar-menu">
        <a href="index.php" class="side-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i><span>الرئيسية</span></a>
        <a href="residential.php" class="side-link <?= $currentPage === 'residential.php' ? 'active' : '' ?>"><i class="fa-solid fa-house-chimney"></i><span>المنطقة السكنية</span></a>
        <a href="healthcare.php" class="side-link <?= $currentPage === 'healthcare.php' ? 'active' : '' ?>"><i class="fa-solid fa-heart-pulse"></i><span>المنطقة الصحية</span></a>
        <a href="education.php" class="side-link <?= $currentPage === 'education.php' ? 'active' : '' ?>"><i class="fa-solid fa-graduation-cap"></i><span>منطقة التعليم</span></a>
        <a href="transportation.php" class="side-link <?= $currentPage === 'transportation.php' ? 'active' : '' ?>"><i class="fa-solid fa-car"></i><span>النقل والمرور</span></a>
        <a href="commercial.php" class="side-link <?= $currentPage === 'commercial.php' ? 'active' : '' ?>"><i class="fa-solid fa-cart-shopping"></i><span>المنطقة التجارية</span></a>
        <a href="environmental.php" class="side-link <?= $currentPage === 'environmental.php' ? 'active' : '' ?>"><i class="fa-solid fa-leaf"></i><span>المنطقة البيئية</span></a>
        <a href="emergency.php" class="side-link <?= $currentPage === 'emergency.php' ? 'active' : '' ?>"><i class="fa-solid fa-shield-halved"></i><span>الأمن والطوارئ</span></a>
        <a href="city-center.php" class="side-link <?= $currentPage === 'city-center.php' ? 'active' : '' ?>"><i class="fa-solid fa-building-columns"></i><span>مركز المدينة</span></a>

        <div class="sidebar-divider"></div>

        <a href="map.php" class="side-link <?= $currentPage === 'map.php' ? 'active' : '' ?>"><i class="fa-regular fa-map"></i><span>خريطة المدينة</span></a>
        <a href="notifications.php" class="side-link notification-link <?= $currentPage === 'notifications.php' ? 'active' : '' ?>"><i class="fa-regular fa-bell"></i><span>إشعارات</span><b class="side-notification">3</b></a>
        <a href="profile.php" class="side-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>"><i class="fa-solid fa-user"></i><span>الملف الشخصي</span></a>
        <a href="settings.php" class="side-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"><i class="fa-solid fa-gear"></i><span>الإعدادات</span></a>
        <?php if ($isLoggedIn): ?>
            <a href="logout.php" class="side-link logout-link"><i class="fa-solid fa-right-from-bracket"></i><span>تسجيل الخروج</span></a>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <p>"مدينتنا ... مستقبل أفضل"</p>
        <span>Our City .. A Smarter Tomorrow</span>
    </div>
</aside>

<script>
(function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (!sidebarToggle || sidebarToggle.dataset.initialized === 'true') return;
    sidebarToggle.dataset.initialized = 'true';

    sidebarToggle.addEventListener('click', function () {
        document.body.classList.toggle('sidebar-hidden');
        const icon = sidebarToggle.querySelector('i');
        if (!icon) return;
        if (document.body.classList.contains('sidebar-hidden')) {
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-arrow-right');
        } else {
            icon.classList.remove('fa-arrow-right');
            icon.classList.add('fa-bars');
        }
    });
})();
</script>
