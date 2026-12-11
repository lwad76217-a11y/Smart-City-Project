<?php
session_start();

/*
|--------------------------------------------------------------------------
| تسجيل الخروج
|--------------------------------------------------------------------------
| حذف جميع بيانات جلسة المستخدم الحالية
*/

$_SESSION = [];

// حذف Session Cookie إذا كانت موجودة
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// إنهاء الجلسة
session_destroy();

// العودة إلى صفحة تسجيل الدخول
header("Location: login.php");
exit;
?>