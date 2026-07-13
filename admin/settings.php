<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول وصلاحيات المدير
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

$userName = $_SESSION['user_name'] ?? 'مدير';
$userId = $_SESSION['user_id'];

// ============================================================
// التحقق من وجود جدول settings بالأعمدة الصحيحة
// ============================================================
try {
    // التحقق من وجود جدول settings
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            setting_group VARCHAR(50) DEFAULT 'general',
            description TEXT,
            is_public TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// التأكد من وجود جميع الأعمدة المطلوبة
// ============================================================
try {
    // التحقق من وجود عمود setting_group
    $stmt = $pdo->query("SHOW COLUMNS FROM settings LIKE 'setting_group'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE settings ADD COLUMN setting_group VARCHAR(50) DEFAULT 'general'");
    }
    
    // التحقق من وجود عمود description
    $stmt = $pdo->query("SHOW COLUMNS FROM settings LIKE 'description'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE settings ADD COLUMN description TEXT");
    }
    
    // التحقق من وجود عمود is_public
    $stmt = $pdo->query("SHOW COLUMNS FROM settings LIKE 'is_public'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE settings ADD COLUMN is_public TINYINT(1) DEFAULT 1");
    }
} catch (PDOException $e) {
    // تجاهل الأخطاء
}

// ============================================================
// إدخال الإعدادات الافتراضية إذا لم تكن موجودة
// ============================================================
$defaultSettings = [
    ['site_name', 'FitArabia', 'general', 'اسم الموقع'],
    ['site_description', 'منصة اللياقة الذكية', 'general', 'وصف الموقع'],
    ['site_language', 'ar', 'general', 'لغة الموقع'],
    ['timezone', 'Africa/Algiers', 'general', 'المنطقة الزمنية'],
    ['maintenance_mode', '0', 'general', 'وضع الصيانة'],
    ['registration_enabled', '1', 'general', 'تفعيل التسجيل'],
    ['default_user_role', 'user', 'general', 'الدور الافتراضي للمستخدمين'],
    ['free_trial_days', '7', 'subscriptions', 'عدد أيام التجربة المجانية'],
    ['premium_price', '2999', 'subscriptions', 'سعر الاشتراك المميز'],
    ['elite_price', '4999', 'subscriptions', 'سعر الاشتراك النخبة'],
    ['currency', 'DA', 'subscriptions', 'عملة الموقع'],
    ['paypal_enabled', '0', 'payment', 'تفعيل PayPal'],
    ['paypal_client_id', '', 'payment', 'PayPal Client ID'],
    ['paypal_secret', '', 'payment', 'PayPal Secret'],
    ['cib_enabled', '0', 'payment', 'تفعيل CIB'],
    ['edahabia_enabled', '0', 'payment', 'تفعيل إدahabia'],
    ['max_upload_size', '5', 'general', 'الحد الأقصى لحجم الملفات (MB)'],
    ['allowed_file_types', 'jpg,jpeg,png,gif,pdf,doc,docx', 'general', 'أنواع الملفات المسموحة'],
];

foreach ($defaultSettings as $setting) {
    try {
        // التحقق من وجود الإعداد
        $stmt = $pdo->prepare("SELECT id FROM settings WHERE setting_key = ?");
        $stmt->execute([$setting[0]]);
        if ($stmt->rowCount() == 0) {
            // إدراج الإعداد الجديد
            $stmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value, setting_group, description) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$setting[0], $setting[1], $setting[2], $setting[3]]);
        }
    } catch (PDOException $e) {
        // تجاهل الأخطاء
    }
}

// ============================================================
// جلب جميع الإعدادات
// ============================================================
$settings = [];
try {
    $stmt = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $settings = [];
}

// ============================================================
// معالجة تحديث الإعدادات
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    try {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $settingKey = substr($key, 8);
                $settingValue = $value;
                
                // معالجة القيم المنطقية
                if (isset($_POST['checkbox_' . $settingKey])) {
                    $settingValue = '1';
                }
                
                // تحديث الإعداد
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET setting_value = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE setting_key = ?
                ");
                $stmt->execute([$settingValue, $settingKey]);
            }
        }
        
        $success = true;
        $_SESSION['success_message'] = 'تم تحديث الإعدادات بنجاح';
        
        // إعادة جلب الإعدادات
        $stmt = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
        $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // تسجيل النشاط
        try {
            $stmt = $pdo->prepare("
                INSERT INTO activities (user_id, action, type, description) 
                VALUES (?, 'تحديث إعدادات المنصة', 'update', 'تم تحديث إعدادات المنصة')
            ");
            $stmt->execute([$userId]);
        } catch (PDOException $e) {}
        
    } catch (PDOException $e) {
        $errors[] = 'حدث خطأ أثناء تحديث الإعدادات: ' . $e->getMessage();
    }
}

// ============================================================
// معالجة إعادة تعيين الإعدادات
// ============================================================
if (isset($_GET['reset']) && $_GET['reset'] == 'defaults') {
    try {
        foreach ($defaultSettings as $setting) {
            $stmt = $pdo->prepare("
                UPDATE settings 
                SET setting_value = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE setting_key = ?
            ");
            $stmt->execute([$setting[1], $setting[0]]);
        }
        $_SESSION['success_message'] = 'تم إعادة تعيين الإعدادات إلى القيم الافتراضية';
        header("Location: settings.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'حدث خطأ أثناء إعادة التعيين';
        header("Location: settings.php");
        exit();
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getGroupLabel($group) {
    $labels = [
        'general' => 'الإعدادات العامة',
        'subscriptions' => 'الإشتراكات',
        'payment' => 'طرق الدفع'
    ];
    return $labels[$group] ?? $group;
}

function getGroupIcon($group) {
    $icons = [
        'general' => 'fa-cog',
        'subscriptions' => 'fa-credit-card',
        'payment' => 'fa-money-bill-wave'
    ];
    return $icons[$group] ?? 'fa-cog';
}

function getSettingType($value) {
    // تحديد نوع الإعداد بناءً على القيمة
    if ($value === '0' || $value === '1') {
        return 'boolean';
    }
    if (is_numeric($value) && strpos($value, '.') !== false) {
        return 'number';
    }
    if (strlen($value) > 200) {
        return 'textarea';
    }
    return 'text';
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

        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: #0f172a;
            padding: 30px 20px;
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
            box-shadow: -4px 0 30px rgba(0, 0, 0, 0.3);
            border-left: 1px solid rgba(255, 255, 255, 0.05);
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

        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
            background: #0f172a;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            flex-wrap: wrap;
            gap: 12px;
        }

        .header .page-title h2 {
            font-weight: 800;
            color: #f1f5f9;
            margin: 0;
            font-size: 1.8rem;
        }

        .header .page-title p {
            color: #94a3b8;
            margin: 0;
            font-size: 0.9rem;
        }

        .header .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .header .header-actions .btn-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a0b3cc;
            transition: 0.2s;
            text-decoration: none;
        }

        .header .header-actions .btn-icon:hover {
            background: rgba(45, 143, 71, 0.15);
            border-color: #2d8f47;
            color: #4ade80;
        }

        .admin-badge {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171;
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            font-weight: 600;
            border: 1px solid rgba(220, 38, 38, 0.2);
        }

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
            background: rgba(0, 0, 0, 0.7);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        .settings-container {
            background: #1a2332;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .settings-group {
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .settings-group:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .settings-group-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #f1f5f9;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .settings-group-title i { 
            color: #4caf50; 
            width: 24px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 16px;
            color: #f1f5f9;
            font-family: 'Tajawal', sans-serif;
            transition: 0.2s;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45, 143, 71, 0.1);
            color: #f1f5f9;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-label {
            color: #94a3b8;
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        .form-check-input {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #2d8f47;
            border-color: #2d8f47;
        }

        .form-check-label {
            color: #e2e8f0;
            cursor: pointer;
        }

        .btn-save {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(45, 143, 71, 0.25);
            color: white;
        }

        .btn-reset {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
            text-decoration: none;
            display: inline-block;
        }

        .btn-reset:hover {
            background: rgba(239, 68, 68, 0.25);
            color: #ef4444;
        }

        .alert-custom {
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
            border: none;
        }

        .alert-custom.success {
            background: rgba(76, 175, 80, 0.15);
            color: #4caf50;
            border: 1px solid rgba(76, 175, 80, 0.15);
        }

        .alert-custom.error {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.15);
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .main-content { margin-right: 0; padding: 20px; }
            .hamburger { display: flex; }
            .header .page-title h2 { font-size: 1.4rem; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 16px; }
            .settings-container { padding: 20px; }
            .header { flex-wrap: wrap; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
            .btn-save, .btn-reset { width: 100%; text-align: center; margin-top: 8px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #2d8f47; border-radius: 10px; }
    </style>
</head>

<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo-icon">💪</div>
            <h3>FitArabia</h3>
            <small>منصة اللياقة الذكية</small>
        </div>

        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="users.php" class="nav-item">
            <i class="fas fa-users"></i> المستخدمين
        </a>
        <a href="coaches.php" class="nav-item">
            <i class="fas fa-users-cog"></i> المدربين
        </a>
        <a href="teachers.php" class="nav-item">
            <i class="fas fa-chalkboard-teacher"></i> المدرسين
        </a>
        <a href="subscriptions.php" class="nav-item">
            <i class="fas fa-credit-card"></i> الإشتراكات
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-alt"></i> التقارير
        </a>
        <a href="settings.php" class="nav-item active">
            <i class="fas fa-cog"></i> الإعدادات
        </a>

        <div class="user-profile">
            <div class="avatar">👤</div>
            <div class="info">
                <p class="name"><?= htmlspecialchars($userName) ?></p>
                <p class="role">مدير</p>
            </div>
            <a href="../auth/logout.php" style="color: #7a8aa3; text-decoration: none;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <div class="main-content">

        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>الإعدادات</h2>
                    <p>تخصيص إعدادات المنصة وإدارة التكوينات</p>
                </div>
            </div>
            <div class="header-actions">
                <span class="admin-badge">👑 مدير</span>
                <a href="#" class="btn-icon" title="الإشعارات">
                    <i class="fas fa-bell"></i>
                </a>
                <a href="#" class="btn-icon" title="اللغة">
                    <i class="fas fa-globe"></i>
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert-custom success">
                <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success_message'] ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error_message'] ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="settings-container">
            <form method="POST" action="">
                <input type="hidden" name="update_settings" value="1">
                
                <?php if (count($settings) > 0): ?>
                    <?php
                    $currentGroup = '';
                    foreach ($settings as $setting):
                        if ($setting['setting_group'] != $currentGroup):
                            if ($currentGroup != ''): ?>
                                </div>
                            <?php endif; ?>
                            <div class="settings-group">
                                <div class="settings-group-title">
                                    <i class="fas <?= getGroupIcon($setting['setting_group']) ?>"></i>
                                    <?= getGroupLabel($setting['setting_group']) ?>
                                </div>
                            <?php $currentGroup = $setting['setting_group'];
                        endif;
                        
                        $settingType = getSettingType($setting['setting_value']);
                    ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="setting_<?= $setting['setting_key'] ?>" class="form-label">
                                <?= htmlspecialchars($setting['description'] ?? $setting['setting_key']) ?>
                            </label>
                        </div>
                        <div class="col-md-8">
                            <?php if ($settingType == 'boolean'): ?>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" 
                                           id="setting_<?= $setting['setting_key'] ?>" 
                                           name="checkbox_<?= $setting['setting_key'] ?>"
                                           value="1"
                                           <?= $setting['setting_value'] == '1' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="setting_<?= $setting['setting_key'] ?>">
                                        <?= $setting['setting_value'] == '1' ? 'مفعل' : 'غير مفعل' ?>
                                    </label>
                                </div>
                                <input type="hidden" name="setting_<?= $setting['setting_key'] ?>" value="<?= $setting['setting_value'] ?>">
                            
                            <?php elseif ($settingType == 'textarea'): ?>
                                <textarea class="form-control" 
                                          id="setting_<?= $setting['setting_key'] ?>" 
                                          name="setting_<?= $setting['setting_key'] ?>" 
                                          rows="3"><?= htmlspecialchars($setting['setting_value']) ?></textarea>
                            
                            <?php elseif ($settingType == 'number'): ?>
                                <input type="number" class="form-control" 
                                       id="setting_<?= $setting['setting_key'] ?>" 
                                       name="setting_<?= $setting['setting_key'] ?>" 
                                       value="<?= htmlspecialchars($setting['setting_value']) ?>"
                                       step="0.01" min="0">
                            
                            <?php else: ?>
                                <input type="text" class="form-control" 
                                       id="setting_<?= $setting['setting_key'] ?>" 
                                       name="setting_<?= $setting['setting_key'] ?>" 
                                       value="<?= htmlspecialchars($setting['setting_value']) ?>">
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                    
                    <?php if ($currentGroup != ''): ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="text-center text-secondary py-4">
                        <i class="fas fa-cog fa-3x mb-3 d-block"></i>
                        <p>لا توجد إعدادات متاحة</p>
                    </div>
                <?php endif; ?>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save me-2"></i> حفظ الإعدادات
                        </button>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <a href="?reset=defaults" class="btn-reset" 
                           onclick="return confirm('هل أنت متأكد من إعادة تعيين جميع الإعدادات إلى القيم الافتراضية؟')">
                            <i class="fas fa-undo me-2"></i> إعادة تعيين الإعدادات
                        </a>
                    </div>
                </div>
            </form>
        </div>

    </div>

    <script>
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            sidebarOverlay.classList.toggle('open');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);

        document.querySelectorAll('.form-check-input[type="checkbox"]').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const label = this.closest('.form-check').querySelector('.form-check-label');
                if (this.checked) {
                    label.textContent = 'مفعل';
                    const hiddenInput = this.closest('.col-md-8').querySelector('input[type="hidden"]');
                    if (hiddenInput) {
                        hiddenInput.value = '1';
                    }
                } else {
                    label.textContent = 'غير مفعل';
                    const hiddenInput = this.closest('.col-md-8').querySelector('input[type="hidden"]');
                    if (hiddenInput) {
                        hiddenInput.value = '0';
                    }
                }
            });
        });

        setTimeout(() => {
            document.querySelectorAll('.alert-custom').forEach(el => {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 500);
            });
        }, 5000);
    </script>

</body>
</html>