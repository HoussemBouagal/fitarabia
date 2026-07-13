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

// التحقق من وجود معرف المستخدم
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$userId = (int)$_GET['id'];

// ============================================================
// جلب بيانات المستخدم
// ============================================================
$user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'حدث خطأ في جلب بيانات المستخدم';
    header("Location: users.php");
    exit();
}

if (!$user) {
    $_SESSION['error_message'] = 'المستخدم غير موجود';
    header("Location: users.php");
    exit();
}

// منع تعديل المدير الرئيسي (نفسه)
$isSelfEdit = ($userId == $_SESSION['user_id']);

// ============================================================
// معالجة تحديث البيانات
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? 'male';
    $role = $_POST['role'] ?? 'user';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // التحقق من صحة البيانات
    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    if (!in_array($role, ['user', 'teacher', 'coach', 'admin'])) {
        $errors[] = 'الدور غير صحيح';
    }

    // التحقق من عدم تكرار البريد الإلكتروني (باستثناء المستخدم الحالي)
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            $errors[] = 'البريد الإلكتروني مستخدم من قبل';
        }
    } catch (PDOException $e) {
        $errors[] = 'حدث خطأ في التحقق من البريد الإلكتروني';
    }

    // التحقق من كلمة المرور إذا تم تغييرها
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        }
        if ($password !== $confirm_password) {
            $errors[] = 'كلمة المرور غير متطابقة';
        }
    }

    // منع تغيير دور المدير الرئيسي
    if ($isSelfEdit && $role !== 'admin') {
        $errors[] = 'لا يمكن تغيير دور المدير الرئيسي';
    }

    // منع تعطيل المدير الرئيسي
    if ($isSelfEdit && $is_active == 0) {
        $errors[] = 'لا يمكن تعطيل حساب المدير الرئيسي';
    }

    // إذا لم توجد أخطاء، قم بتحديث البيانات
    if (empty($errors)) {
        try {
            if (!empty($password)) {
                // تحديث مع كلمة المرور
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, phone = ?, gender = ?, 
                        role = ?, is_active = ?, password = ?
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $email, $phone, $gender, $role, $is_active, $hashed_password, $userId]);
            } else {
                // تحديث بدون كلمة المرور
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, phone = ?, gender = ?, 
                        role = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $email, $phone, $gender, $role, $is_active, $userId]);
            }

            $success = true;
            $_SESSION['success_message'] = 'تم تحديث بيانات المستخدم بنجاح';

            // إعادة جلب بيانات المستخدم
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ أثناء تحديث البيانات: ' . $e->getMessage();
        }
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getRoleLabel($role) {
    $labels = [
        'user' => 'مستخدم',
        'teacher' => 'أستاذ',
        'coach' => 'مدرب',
        'admin' => 'مدير'
    ];
    return $labels[$role] ?? $role;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل مستخدم | FitArabia</title>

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

        /* ===== SIDEBAR ===== */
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

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
            background: #0f172a;
        }

        /* ===== HEADER ===== */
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
            background: rgba(0, 0, 0, 0.7);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        /* ===== FORM ===== */
        .form-container {
            background: #1a2332;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.05);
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

        .form-select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 16px;
            color: #f1f5f9;
            font-family: 'Tajawal', sans-serif;
        }

        .form-select:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45, 143, 71, 0.1);
        }

        .form-select option {
            background: #1a2332;
            color: #f1f5f9;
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

        .btn-cancel {
            background: rgba(255, 255, 255, 0.05);
            color: #94a3b8;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 10px 30px;
            border-radius: 12px;
            font-weight: 500;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
            text-decoration: none;
            display: inline-block;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #f1f5f9;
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

        .user-info-box {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 16px 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 20px;
        }

        .user-info-box .label {
            color: #64748b;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .user-info-box .value {
            color: #f1f5f9;
            font-size: 0.95rem;
            font-weight: 500;
        }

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
            .header .page-title h2 { font-size: 1.4rem; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 16px; }
            .form-container { padding: 20px; }
            .header { flex-wrap: wrap; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #2d8f47; border-radius: 10px; }
    </style>
</head>

<body>

    <!-- ===== SIDEBAR OVERLAY ===== -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo-icon">💪</div>
            <h3>FitArabia</h3>
            <small>منصة اللياقة الذكية</small>
        </div>

        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="users.php" class="nav-item active">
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
        <a href="settings.php" class="nav-item">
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

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== HEADER ===== -->
        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>تعديل مستخدم</h2>
                    <p>تعديل بيانات المستخدم <?= htmlspecialchars($user['full_name']) ?></p>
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

        <!-- ===== MESSAGES ===== -->
        <?php if ($success): ?>
            <div class="alert-custom success">
                <i class="fas fa-check-circle me-2"></i> تم تحديث بيانات المستخدم بنجاح
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- ===== USER INFO ===== -->
        <div class="user-info-box">
            <div class="row">
                <div class="col-md-4">
                    <div class="label">المعرف</div>
                    <div class="value">#<?= $user['id'] ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">تاريخ التسجيل</div>
                    <div class="value"><?= date('d M Y, h:i A', strtotime($user['created_at'])) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">آخر تحديث</div>
                    <div class="value"><?= date('d M Y, h:i A', strtotime($user['updated_at'])) ?></div>
                </div>
            </div>
        </div>

        <!-- ===== FORM ===== -->
        <div class="form-container">
            <form method="POST" action="">
                <div class="row">
                    <!-- الاسم الكامل -->
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">الاسم الكامل *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>

                    <!-- البريد الإلكتروني -->
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>

                    <!-- رقم الهاتف -->
                    <div class="col-md-6 mb-3">
                        <label for="phone" class="form-label">رقم الهاتف</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                               placeholder="05xxxxxxxx">
                    </div>

                    <!-- الجنس -->
                    <div class="col-md-6 mb-3">
                        <label for="gender" class="form-label">الجنس</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="male" <?= $user['gender'] === 'male' ? 'selected' : '' ?>>ذكر</option>
                            <option value="female" <?= $user['gender'] === 'female' ? 'selected' : '' ?>>أنثى</option>
                        </select>
                    </div>

                    <!-- الدور -->
                    <div class="col-md-6 mb-3">
                        <label for="role" class="form-label">الدور *</label>
                        <select class="form-select" id="role" name="role" <?= $isSelfEdit ? 'disabled' : '' ?>>
                            <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>مستخدم</option>
                            <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>أستاذ</option>
                            <option value="coach" <?= $user['role'] === 'coach' ? 'selected' : '' ?>>مدرب</option>
                            <?php if (!$isSelfEdit): ?>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>مدير</option>
                            <?php endif; ?>
                        </select>
                        <?php if ($isSelfEdit): ?>
                            <small class="text-muted" style="display:block;margin-top:4px;">
                                <i class="fas fa-info-circle"></i> لا يمكن تغيير دور المدير الرئيسي
                            </small>
                            <input type="hidden" name="role" value="admin">
                        <?php endif; ?>
                    </div>

                    <!-- الحالة -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">حالة الحساب</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   value="1" <?= $user['is_active'] ? 'checked' : '' ?>
                                   <?= $isSelfEdit ? 'disabled' : '' ?>>
                            <label class="form-check-label" for="is_active">
                                <?= $user['is_active'] ? 'نشط' : 'غير نشط' ?>
                            </label>
                        </div>
                        <?php if ($isSelfEdit): ?>
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> لا يمكن تعطيل حساب المدير الرئيسي
                            </small>
                            <input type="hidden" name="is_active" value="1">
                        <?php endif; ?>
                    </div>

                    <!-- كلمة المرور الجديدة -->
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">كلمة المرور الجديدة</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="اترك فارغاً إذا لم ترغب في التغيير">
                        <small class="text-muted">يجب أن تكون 6 أحرف على الأقل</small>
                    </div>

                    <!-- تأكيد كلمة المرور -->
                    <div class="col-md-6 mb-3">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="أعد كتابة كلمة المرور الجديدة">
                    </div>

                    <!-- الأزرار -->
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save me-2"></i> حفظ التغييرات
                        </button>
                        <a href="users.php" class="btn-cancel me-2">
                            <i class="fas fa-times me-2"></i> إلغاء
                        </a>
                    </div>
                </div>
            </form>
        </div>

    </div>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // ===== SIDEBAR TOGGLE =====
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            sidebarOverlay.classList.toggle('open');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);

        // ===== UPDATE STATUS LABEL =====
        const statusCheckbox = document.getElementById('is_active');
        if (statusCheckbox) {
            statusCheckbox.addEventListener('change', function() {
                const label = this.closest('.form-check').querySelector('.form-check-label');
                if (this.checked) {
                    label.textContent = 'نشط';
                } else {
                    label.textContent = 'غير نشط';
                }
            });
        }

        // ===== AUTO HIDE ALERTS =====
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