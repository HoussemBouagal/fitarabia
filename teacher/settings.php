<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'teacher') {
    header("Location: ../user/dashboard.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'أستاذ';

// ============================================================
// جلب بيانات الأستاذ
// ============================================================
$teacherId = null;
$teacher = null;

try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM teachers WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher) {
        $teacherId = $teacher['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO teachers (user_id, first_name, last_name, specialization)
            VALUES (:user_id, :first_name, :last_name, 'التربية البدنية')
        ");
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => ''
        ]);
        $teacherId = $pdo->lastInsertId();
    }
} catch (PDOException $e) {
    $teacherId = 1;
}

// ============================================================
// معالجة تحديث الإعدادات
// ============================================================
$message = '';
$messageType = '';

// خيارات الإعدادات المتاحة
$settings = [
    'language' => [
        'label' => 'اللغة',
        'options' => [
            'ar' => 'العربية',
            'en' => 'English',
            'fr' => 'Français'
        ],
        'default' => 'ar',
        'icon' => 'fa-globe'
    ],
    'notifications' => [
        'label' => 'الإشعارات',
        'options' => [
            'all' => 'جميع الإشعارات',
            'important' => 'المهمة فقط',
            'none' => 'لا إشعارات'
        ],
        'default' => 'all',
        'icon' => 'fa-bell'
    ],
    'privacy' => [
        'label' => 'الخصوصية',
        'options' => [
            'public' => 'عام',
            'friends' => 'الأصدقاء فقط',
            'private' => 'خاص'
        ],
        'default' => 'private',
        'icon' => 'fa-lock'
    ],
    'theme' => [
        'label' => 'المظهر',
        'options' => [
            'dark' => 'داكن',
            'light' => 'فاتح',
            'system' => 'حسب النظام'
        ],
        'default' => 'dark',
        'icon' => 'fa-palette'
    ]
];

// جلب إعدادات المستخدم من قاعدة البيانات
$userSettings = [];
try {
    // إنشاء جدول user_settings إذا لم يكن موجوداً
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL UNIQUE,
            language VARCHAR(10) DEFAULT 'ar',
            notifications VARCHAR(20) DEFAULT 'all',
            privacy VARCHAR(20) DEFAULT 'private',
            theme VARCHAR(20) DEFAULT 'dark',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

try {
    $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $userSettings = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $userSettings = [];
}

// تحديث الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $language = $_POST['language'] ?? 'ar';
    $notifications = $_POST['notifications'] ?? 'all';
    $privacy = $_POST['privacy'] ?? 'private';
    $theme = $_POST['theme'] ?? 'dark';
    
    try {
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'user_settings'");
        if ($tableCheck->rowCount() == 0) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user_settings (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL UNIQUE,
                    language VARCHAR(10) DEFAULT 'ar',
                    notifications VARCHAR(20) DEFAULT 'all',
                    privacy VARCHAR(20) DEFAULT 'private',
                    theme VARCHAR(20) DEFAULT 'dark',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO user_settings (user_id, language, notifications, privacy, theme)
            VALUES (:user_id, :language, :notifications, :privacy, :theme)
            ON DUPLICATE KEY UPDATE
                language = VALUES(language),
                notifications = VALUES(notifications),
                privacy = VALUES(privacy),
                theme = VALUES(theme),
                updated_at = NOW()
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'language' => $language,
            'notifications' => $notifications,
            'privacy' => $privacy,
            'theme' => $theme
        ]);
        
        $message = '✅ تم تحديث الإعدادات بنجاح';
        $messageType = 'success';
        
        $userSettings['language'] = $language;
        $userSettings['notifications'] = $notifications;
        $userSettings['privacy'] = $privacy;
        $userSettings['theme'] = $theme;
        
        $_SESSION['user_language'] = $language;
        
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في تحديث الإعدادات: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// دمج الإعدادات مع القيم الافتراضية
$currentSettings = [];
foreach ($settings as $key => $setting) {
    $currentSettings[$key] = $userSettings[$key] ?? $setting['default'];
}

function getOptionLabel($settingKey, $value, $settings) {
    return $settings[$settingKey]['options'][$value] ?? $value;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Tajawal', sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            min-height: 100vh;
        }

        /* ===== SIDEBAR (يمين) ===== */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, #0b1e2b 0%, #162d3f 100%);
            padding: 30px 20px;
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
            box-shadow: -4px 0 30px rgba(0, 0, 0, 0.1);
        }

        .sidebar .brand {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .sidebar .brand .logo-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 2rem;
            color: white;
            box-shadow: 0 8px 24px rgba(45, 143, 71, 0.25);
        }

        .sidebar .brand h3 {
            color: white;
            font-weight: 800;
            font-size: 1.5rem;
            margin: 0;
            background: linear-gradient(135deg, #86efac, #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .sidebar .brand small {
            color: #7a8aa3;
            font-size: 0.75rem;
            display: block;
            -webkit-text-fill-color: #7a8aa3;
        }

        .sidebar .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 14px;
            color: #a0b3cc;
            text-decoration: none;
            transition: 0.2s;
            margin-bottom: 4px;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .sidebar .nav-item:hover {
            background: rgba(255, 255, 255, 0.06);
            color: white;
        }

        .sidebar .nav-item.active {
            background: rgba(45, 143, 71, 0.15);
            color: #4ade80;
            border: 1px solid rgba(45, 143, 71, 0.15);
        }

        .sidebar .nav-item i {
            width: 22px;
            font-size: 1.1rem;
        }

        .sidebar .user-profile {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar .user-profile .avatar {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .sidebar .user-profile .info {
            flex: 1;
        }

        .sidebar .user-profile .info .name {
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            margin: 0;
        }

        .sidebar .user-profile .info .role {
            color: #7a8aa3;
            font-size: 0.75rem;
            margin: 0;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
        }

        /* ===== HEADER ===== */
        .header {
            background: #1e293b;
            padding: 14px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
            flex-wrap: wrap;
            gap: 8px;
        }

        .header .brand { display: flex; align-items: center; gap: 12px; }
        .header .brand .icon {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, #1a237e, #283593);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: white;
            box-shadow: 0 4px 15px rgba(26,35,126,0.3);
        }
        .header .brand h5 { font-weight: 800; font-size: 1.15rem; margin: 0; color: #f8fafc; }
        .header .brand small { color: #94a3b8; font-size: 0.7rem; display: block; margin-top: -2px; }
        .header .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .header .back-btn {
            color: #94a3b8; text-decoration: none; font-size: 0.85rem;
            padding: 6px 14px; border-radius: 12px;
            background: rgba(255,255,255,0.05);
            transition: 0.3s; border: 1px solid transparent;
        }
        .header .back-btn:hover { background: rgba(255,255,255,0.1); color: #f8fafc; border-color: rgba(255,255,255,0.1); }
        .role-badge {
            background: rgba(26,35,126,0.2);
            color: #90caf9;
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            font-weight: 600;
            border: 1px solid rgba(144,202,249,0.15);
        }

        /* ===== HAMBURGER ===== */
        .hamburger {
            display: none;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #ffffff;
            cursor: pointer;
            transition: 0.2s;
        }

        .hamburger:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        .container-custom { max-width: 700px; margin: 0 auto; padding: 20px 16px; }

        .settings-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 16px;
            transition: 0.3s;
        }
        .settings-card:hover { border-color: rgba(255,255,255,0.08); }

        .settings-card .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .settings-card .card-header .icon {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: rgba(46,125,50,0.15);
            display: flex; align-items: center; justify-content: center;
            color: #4caf50;
            font-size: 1rem;
        }
        .settings-card .card-header h6 {
            font-weight: 700;
            font-size: 1rem;
            margin: 0;
            color: #f1f5f9;
        }

        .setting-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .setting-row:last-child { border-bottom: none; }

        .setting-row .label {
            font-size: 0.9rem;
            color: #e2e8f0;
            font-weight: 500;
        }
        .setting-row .label small {
            color: #94a3b8;
            font-size: 0.75rem;
            display: block;
            font-weight: 400;
        }

        .setting-row select {
            background: #0f172a;
            color: #f1f5f9;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.85rem;
            font-family: 'Tajawal', sans-serif;
            min-width: 140px;
            cursor: pointer;
            transition: 0.2s;
        }
        .setting-row select:focus {
            outline: none;
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
        }
        .setting-row select option { background: #1e293b; color: #f1f5f9; }

        .btn-save {
            width: 100%;
            padding: 14px;
            border-radius: 14px;
            border: none;
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            color: white;
            font-weight: 700;
            font-size: 1.05rem;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Tajawal', sans-serif;
            box-shadow: 0 4px 15px rgba(46,125,50,0.25);
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(46,125,50,0.35);
        }
        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-danger-custom {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid rgba(239,68,68,0.2);
            background: rgba(239,68,68,0.08);
            color: #ef4444;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Tajawal', sans-serif;
        }
        .btn-danger-custom:hover {
            background: rgba(239,68,68,0.15);
            border-color: rgba(239,68,68,0.3);
        }

        .alert-custom {
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 16px;
            border: none;
        }
        .alert-custom-success {
            background: rgba(46,125,50,0.12);
            color: #81c784;
            border: 1px solid rgba(46,125,50,0.15);
        }
        .alert-custom-danger {
            background: rgba(239,68,68,0.12);
            color: #ef4444;
            border: 1px solid rgba(239,68,68,0.15);
        }

        .danger-zone {
            border-color: rgba(239,68,68,0.15);
            background: rgba(239,68,68,0.03);
        }
        .danger-zone .card-header .icon {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
        }
        .danger-zone .card-header h6 { color: #ef4444; }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(6px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .modal-overlay.open { display: flex; }

        .modal-box {
            background: #1e293b;
            border-radius: 20px;
            padding: 28px 24px;
            max-width: 420px;
            width: 100%;
            border: 1px solid rgba(255,255,255,0.05);
            text-align: center;
        }
        .modal-box .modal-icon { font-size: 3rem; display: block; margin-bottom: 12px; }
        .modal-box .modal-title { font-weight: 700; font-size: 1.2rem; color: #f1f5f9; margin-bottom: 8px; }
        .modal-box .modal-text { color: #94a3b8; font-size: 0.9rem; margin-bottom: 20px; line-height: 1.6; }
        .modal-box .modal-actions { display: flex; gap: 10px; }
        .modal-box .modal-actions .btn {
            flex: 1;
            padding: 12px;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            font-family: 'Tajawal', sans-serif;
            cursor: pointer;
            transition: 0.3s;
        }
        .modal-box .modal-actions .btn-cancel {
            background: rgba(255,255,255,0.05);
            color: #94a3b8;
        }
        .modal-box .modal-actions .btn-cancel:hover { background: rgba(255,255,255,0.1); }
        .modal-box .modal-actions .btn-danger {
            background: #dc2626;
            color: white;
        }
        .modal-box .modal-actions .btn-danger:hover { background: #b91c1c; }

        .spinner-small {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .main-content { margin-right: 0; padding: 20px; }
            .hamburger { display: flex; }
        }

        @media (max-width: 576px) {
            .header { padding: 10px 14px; }
            .header .brand h5 { font-size: 1rem; }
            .container-custom { padding: 12px; }
            .settings-card { padding: 16px; }
            .setting-row { flex-direction: column; align-items: stretch; gap: 6px; }
            .setting-row select { min-width: 100%; padding: 8px 12px; }
            .modal-box { padding: 20px 16px; }
            .header .actions .back-btn span { display: none; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #2d8f47; border-radius: 10px; }
    </style>
</head>

<body>

    <!-- ===== SIDEBAR OVERLAY ===== -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ===== SIDEBAR (يمين) ===== -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo-icon">💪</div>
            <h3>FitArabia</h3>
            <small>منصة اللياقة الذكية</small>
        </div>

        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="students.php" class="nav-item">
            <i class="fas fa-user-graduate"></i> التلاميذ
        </a>
        <a href="classes.php" class="nav-item">
            <i class="fas fa-chalkboard"></i> الفصول
        </a>
        <a href="exams.php" class="nav-item">
            <i class="fas fa-clipboard-check"></i> الاختبارات
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-alt"></i> التقارير
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i> الملف الشخصي
        </a>
        <a href="settings.php" class="nav-item active">
            <i class="fas fa-cog"></i> الإعدادات
        </a>

        <div class="user-profile">
            <div class="avatar">👤</div>
            <div class="info">
                <p class="name"><?= htmlspecialchars($userName) ?></p>
                <p class="role">أستاذ</p>
            </div>
            <a href="../auth/logout.php" style="color: #7a8aa3; text-decoration: none;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== HEADER ===== -->
        <header class="header">
            <div class="brand">
                <div class="icon">⚙️</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>الإعدادات</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-right"></i> <span>رجوع</span>
                </a>
            </div>
        </header>

        <div class="container-custom">

            <?php if ($message): ?>
                <div class="alert-custom alert-custom-<?= $messageType ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- نموذج الإعدادات -->
            <form method="POST" action="" id="settingsForm">
                <input type="hidden" name="update_settings" value="1">

                <!-- إعدادات عامة -->
                <div class="settings-card">
                    <div class="card-header">
                        <div class="icon"><i class="fas fa-sliders-h"></i></div>
                        <h6>الإعدادات العامة</h6>
                    </div>

                    <!-- اللغة -->
                    <div class="setting-row">
                        <div class="label">
                            <i class="fas fa-globe" style="color:#4caf50; margin-left:6px;"></i> اللغة
                            <small>اختر لغة التطبيق المفضلة</small>
                        </div>
                        <select name="language">
                            <?php foreach ($settings['language']['options'] as $code => $label): ?>
                                <option value="<?= $code ?>" <?= $currentSettings['language'] === $code ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- المظهر -->
                    <div class="setting-row">
                        <div class="label">
                            <i class="fas fa-palette" style="color:#f59e0b; margin-left:6px;"></i> المظهر
                            <small>اختر مظهر التطبيق المفضل</small>
                        </div>
                        <select name="theme">
                            <?php foreach ($settings['theme']['options'] as $code => $label): ?>
                                <option value="<?= $code ?>" <?= $currentSettings['theme'] === $code ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- الإشعارات والخصوصية -->
                <div class="settings-card">
                    <div class="card-header">
                        <div class="icon"><i class="fas fa-shield-alt"></i></div>
                        <h6>الإشعارات والخصوصية</h6>
                    </div>

                    <!-- الإشعارات -->
                    <div class="setting-row">
                        <div class="label">
                            <i class="fas fa-bell" style="color:#3b82f6; margin-left:6px;"></i> الإشعارات
                            <small>اختر نوع الإشعارات التي تريد تلقيها</small>
                        </div>
                        <select name="notifications">
                            <?php foreach ($settings['notifications']['options'] as $code => $label): ?>
                                <option value="<?= $code ?>" <?= $currentSettings['notifications'] === $code ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- الخصوصية -->
                    <div class="setting-row">
                        <div class="label">
                            <i class="fas fa-lock" style="color:#ef4444; margin-left:6px;"></i> الخصوصية
                            <small>من يمكنه رؤية ملفك الشخصي</small>
                        </div>
                        <select name="privacy">
                            <?php foreach ($settings['privacy']['options'] as $code => $label): ?>
                                <option value="<?= $code ?>" <?= $currentSettings['privacy'] === $code ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- زر الحفظ -->
                <button type="submit" class="btn-save" id="saveBtn">
                    <i class="fas fa-save"></i> حفظ الإعدادات
                </button>
            </form>

            <!-- منطقة الخطر -->
            <div class="settings-card danger-zone" style="margin-top: 20px;">
                <div class="card-header">
                    <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <h6>منطقة الخطر</h6>
                </div>

                <!-- تغيير كلمة المرور -->
                <div class="setting-row">
                    <div class="label">
                        <i class="fas fa-key" style="color:#f59e0b; margin-left:6px;"></i> تغيير كلمة المرور
                        <small>تحديث كلمة مرور حسابك</small>
                    </div>
                    <a href="../user/change-password.php" class="btn btn-outline-warning btn-sm">
                        <i class="fas fa-edit"></i> تغيير
                    </a>
                </div>

                <!-- حذف الحساب -->
                <div class="setting-row">
                    <div class="label">
                        <i class="fas fa-trash-alt" style="color:#ef4444; margin-left:6px;"></i> حذف الحساب
                        <small style="color:#ef4444;">⚠️ هذا الإجراء لا يمكن التراجع عنه</small>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="openDeleteModal()">
                        <i class="fas fa-trash"></i> حذف
                    </button>
                </div>
            </div>

            <!-- معلومات الحساب -->
            <div class="settings-card" style="margin-top: 16px; background: rgba(255,255,255,0.02);">
                <div class="card-header">
                    <div class="icon"><i class="fas fa-info-circle"></i></div>
                    <h6>معلومات الحساب</h6>
                </div>
                <div class="setting-row">
                    <div class="label">
                        <i class="fas fa-user" style="color:#81c784; margin-left:6px;"></i> الاسم
                        <small><?= htmlspecialchars($userName) ?></small>
                    </div>
                    <a href="profile.php" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-edit"></i> تعديل
                    </a>
                </div>
                <div class="setting-row">
                    <div class="label">
                        <i class="fas fa-envelope" style="color:#60a5fa; margin-left:6px;"></i> البريد الإلكتروني
                        <small><?= htmlspecialchars($_SESSION['user_email'] ?? 'غير محدد') ?></small>
                    </div>
                    <span class="badge bg-success">موثق</span>
                </div>
                <div class="setting-row">
                    <div class="label">
                        <i class="fas fa-calendar-alt" style="color:#f59e0b; margin-left:6px;"></i> تاريخ الانضمام
                        <small><?= date('d M Y') ?></small>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: تأكيد حذف الحساب ===== -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box">
            <span class="modal-icon">⚠️</span>
            <div class="modal-title">حذف الحساب</div>
            <div class="modal-text">
                هل أنت متأكد من رغبتك في حذف حسابك؟<br>
                <strong style="color:#ef4444;">هذا الإجراء لا يمكن التراجع عنه وسيتم حذف جميع بياناتك نهائياً.</strong>
            </div>
            <div class="modal-actions">
                <button class="btn btn-cancel" onclick="closeDeleteModal()">إلغاء</button>
                <a href="../auth/delete-account.php" class="btn btn-danger" style="text-decoration:none; text-align:center; padding:12px; border-radius:12px; flex:1; font-weight:600; font-family:'Tajawal', sans-serif;">
                    نعم، احذف حسابي
                </a>
            </div>
        </div>
    </div>

    <script>
        // ============================================================
        // SIDEBAR TOGGLE
        // ============================================================
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
            }
        });

        // ============================================================
        // DELETE MODAL
        // ============================================================
        function openDeleteModal() {
            document.getElementById('deleteModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });

        // ============================================================
        // FORM SUBMIT - SHOW LOADING
        // ============================================================
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('saveBtn');
            btn.innerHTML = '<span class="spinner-small"></span> جاري الحفظ...';
            btn.disabled = true;
        });

        // ============================================================
        // RESET BUTTON IF MESSAGE SHOWN
        // ============================================================
        <?php if ($message): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('saveBtn');
            btn.innerHTML = '<i class="fas fa-save"></i> حفظ الإعدادات';
            btn.disabled = false;
        });
        <?php endif; ?>

        console.log('⚙️ FitArabia - Settings');
        console.log('👨‍🏫 Teacher:', <?= json_encode($userName) ?>);
        console.log('🎯 Current settings:', <?= json_encode($currentSettings) ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>