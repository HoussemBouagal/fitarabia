<?php
// ============================================================
// تسجيل الخروج - FitArabia
// ============================================================

session_start();

// حذف جميع بيانات الجلسة
$_SESSION = array();

// حذف كوكي الجلسة
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// حذف كوكي التذكر (remember token)
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// تدمير الجلسة
session_destroy();

// توجيه المستخدم إلى صفحة تسجيل الدخول
header("Location: login.php?logout=success");
exit();
?>