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

// ============================================================
// معالجة إضافة مدرب جديد مع جميع المعلومات
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // معلومات المستخدم
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? 'male';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $birth_date = $_POST['birth_date'] ?? null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $current_weight = !empty($_POST['current_weight']) ? (float)$_POST['current_weight'] : null;
    $target_weight = !empty($_POST['target_weight']) ? (float)$_POST['target_weight'] : null;
    $fitness_level = $_POST['fitness_level'] ?? 'beginner';
    $fitness_goal = $_POST['fitness_goal'] ?? 'fitness';
    
    // معلومات المدرب
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $coaching_license = trim($_POST['coaching_license'] ?? '');
    $club = trim($_POST['club'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $wilaya = trim($_POST['wilaya'] ?? '');
    $experience_years = (int)($_POST['experience_years'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    // التحقق من صحة البيانات - معلومات المستخدم
    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    } elseif (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'كلمة المرور غير متطابقة';
    }

    // التحقق من صحة البيانات - معلومات المدرب
    if (empty($first_name)) {
        $errors[] = 'الاسم الأول مطلوب';
    }

    if (empty($last_name)) {
        $errors[] = 'الاسم الأخير مطلوب';
    }

    if (empty($specialization)) {
        $errors[] = 'التخصص مطلوب';
    }

    if ($experience_years < 0) {
        $errors[] = 'عدد سنوات الخبرة يجب أن يكون أكبر من أو يساوي 0';
    }

    // التحقق من عدم تكرار البريد الإلكتروني
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'البريد الإلكتروني مستخدم من قبل';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في التحقق من البريد الإلكتروني';
        }
    }

    // إذا لم توجد أخطاء، قم بإضافة المستخدم والمدرب
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // 1. إضافة المستخدم
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    full_name, email, phone, gender, role, is_active,
                    birth_date, height, current_weight, target_weight,
                    fitness_level, fitness_goal, password
                ) VALUES (?, ?, ?, ?, 'coach', ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $full_name, $email, $phone, $gender, $is_active,
                $birth_date, $height, $current_weight, $target_weight,
                $fitness_level, $fitness_goal, $hashed_password
            ]);

            $userId = $pdo->lastInsertId();
            
            // 2. إضافة المدرب
            $stmt = $pdo->prepare("
                INSERT INTO coaches (
                    user_id, first_name, last_name, specialization, 
                    coaching_license, club, city, wilaya, 
                    experience_years, is_active, is_available
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId, $first_name, $last_name, $specialization,
                $coaching_license, $club, $city, $wilaya,
                $experience_years, $is_active, $is_available
            ]);

            $coachId = $pdo->lastInsertId();
            $success = true;
            $_SESSION['success_message'] = 'تم إضافة المدرب بنجاح';
            
            // تسجيل النشاط
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO activities (user_id, action, type, description) 
                    VALUES (?, 'إضافة مدرب جديد', 'update', ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'تم إضافة مدرب جديد: ' . $full_name . ' (' . $email . ')'
                ]);
            } catch (PDOException $e) {}

            // إعادة توجيه إلى صفحة المدربين
            header("Location: coaches.php");
            exit();

        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ أثناء إضافة المدرب: ' . $e->getMessage();
        }
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getWilayaOptions() {
    $wilayas = [
        'أدرار', 'الشلف', 'الأغواط', 'أم البواقي', 'باتنة', 'بجاية', 'بسكرة',
        'بشار', 'البليدة', 'البويرة', 'تمنراست', 'تبسة', 'تلمسان', 'تيارت',
        'تيزي وزو', 'الجزائر', 'الجلفة', 'جيجل', 'سطيف', 'سعيدة', 'سكيكدة',
        'سيدي بلعباس', 'عنابة', 'قالمة', 'قسنطينة', 'المدية', 'عمر البواقي',
        'وهران', 'الوادي', 'إليزي', 'برج بوعريريج', 'بومرداس', 'الطارف',
        'تندوف', 'تيسمسيلت', 'الوادي', 'خنشلة', 'سوق أهراس', 'تيبازة',
        'ميلة', 'عين الدفلى', 'النعامة', 'عين تيموشنت', 'غرداية', 'غليزان'
    ];
    return $wilayas;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة مدرب جديد | FitArabia</title>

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

        .form-section-title {
            color: #f1f5f9;
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .form-section-title i {
            color: #4caf50;
            margin-left: 8px;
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
        <a href="coaches.php" class="nav-item active">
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

    <div class="main-content">

        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>إضافة مدرب جديد</h2>
                    <p>إضافة مدرب جديد مع جميع المعلومات الشخصية</p>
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

        <?php if (!empty($errors)): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="">

                <!-- المعلومات الشخصية للمستخدم -->
                <div class="form-section-title">
                    <i class="fas fa-user"></i> المعلومات الشخصية
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">الاسم الكامل *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" 
                               placeholder="أدخل الاسم الكامل" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                               placeholder="example@email.com" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone" class="form-label">رقم الهاتف</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                               placeholder="05xxxxxxxx">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="gender" class="form-label">الجنس</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="male" <?= (isset($_POST['gender']) && $_POST['gender'] === 'male') ? 'selected' : '' ?>>ذكر</option>
                            <option value="female" <?= (isset($_POST['gender']) && $_POST['gender'] === 'female') ? 'selected' : '' ?>>أنثى</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="birth_date" class="form-label">تاريخ الميلاد</label>
                        <input type="date" class="form-control" id="birth_date" name="birth_date" 
                               value="<?= htmlspecialchars($_POST['birth_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="height" class="form-label">الطول (سم)</label>
                        <input type="number" class="form-control" id="height" name="height" 
                               value="<?= htmlspecialchars($_POST['height'] ?? '') ?>" 
                               placeholder="مثال: 175" step="0.01">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="current_weight" class="form-label">الوزن الحالي (كغ)</label>
                        <input type="number" class="form-control" id="current_weight" name="current_weight" 
                               value="<?= htmlspecialchars($_POST['current_weight'] ?? '') ?>" 
                               placeholder="مثال: 70" step="0.01">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="target_weight" class="form-label">الوزن المستهدف (كغ)</label>
                        <input type="number" class="form-control" id="target_weight" name="target_weight" 
                               value="<?= htmlspecialchars($_POST['target_weight'] ?? '') ?>" 
                               placeholder="مثال: 65" step="0.01">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="fitness_level" class="form-label">مستوى اللياقة</label>
                        <select class="form-select" id="fitness_level" name="fitness_level">
                            <option value="beginner" <?= (isset($_POST['fitness_level']) && $_POST['fitness_level'] === 'beginner') ? 'selected' : '' ?>>مبتدئ</option>
                            <option value="intermediate" <?= (isset($_POST['fitness_level']) && $_POST['fitness_level'] === 'intermediate') ? 'selected' : '' ?>>متوسط</option>
                            <option value="advanced" <?= (isset($_POST['fitness_level']) && $_POST['fitness_level'] === 'advanced') ? 'selected' : '' ?>>متقدم</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="fitness_goal" class="form-label">الهدف الرياضي</label>
                        <select class="form-select" id="fitness_goal" name="fitness_goal">
                            <option value="weight_loss" <?= (isset($_POST['fitness_goal']) && $_POST['fitness_goal'] === 'weight_loss') ? 'selected' : '' ?>>فقدان الوزن</option>
                            <option value="muscle_gain" <?= (isset($_POST['fitness_goal']) && $_POST['fitness_goal'] === 'muscle_gain') ? 'selected' : '' ?>>بناء العضلات</option>
                            <option value="fitness" <?= (isset($_POST['fitness_goal']) && $_POST['fitness_goal'] === 'fitness') ? 'selected' : '' ?>>اللياقة العامة</option>
                            <option value="health" <?= (isset($_POST['fitness_goal']) && $_POST['fitness_goal'] === 'health') ? 'selected' : '' ?>>الصحة</option>
                            <option value="performance" <?= (isset($_POST['fitness_goal']) && $_POST['fitness_goal'] === 'performance') ? 'selected' : '' ?>>الأداء الرياضي</option>
                        </select>
                    </div>
                </div>

                <!-- كلمة المرور -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-lock"></i> كلمة المرور
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">كلمة المرور *</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="أدخل كلمة المرور" required>
                        <small class="text-muted">يجب أن تكون 6 أحرف على الأقل</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور *</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="أعد كتابة كلمة المرور" required>
                    </div>
                </div>

                <!-- معلومات المدرب -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-id-card"></i> معلومات المدرب
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">الاسم الأول *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" 
                               placeholder="أدخل الاسم الأول" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">الاسم الأخير *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" 
                               placeholder="أدخل الاسم الأخير" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="specialization" class="form-label">التخصص *</label>
                        <input type="text" class="form-control" id="specialization" name="specialization" 
                               value="<?= htmlspecialchars($_POST['specialization'] ?? '') ?>" 
                               placeholder="مثال: كرة القدم، كرة السلة، سباحة" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="coaching_license" class="form-label">رخصة التدريب</label>
                        <input type="text" class="form-control" id="coaching_license" name="coaching_license" 
                               value="<?= htmlspecialchars($_POST['coaching_license'] ?? '') ?>" 
                               placeholder="رقم الرخصة أو الشهادة">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="club" class="form-label">النادي</label>
                        <input type="text" class="form-control" id="club" name="club" 
                               value="<?= htmlspecialchars($_POST['club'] ?? '') ?>" 
                               placeholder="اسم النادي">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="experience_years" class="form-label">سنوات الخبرة</label>
                        <input type="number" class="form-control" id="experience_years" name="experience_years" 
                               value="<?= htmlspecialchars($_POST['experience_years'] ?? 0) ?>" 
                               min="0" step="1">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="city" class="form-label">المدينة</label>
                        <input type="text" class="form-control" id="city" name="city" 
                               value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" 
                               placeholder="اسم المدينة">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="wilaya" class="form-label">الولاية</label>
                        <select class="form-select" id="wilaya" name="wilaya">
                            <option value="">-- اختر الولاية --</option>
                            <?php foreach (getWilayaOptions() as $wilaya): ?>
                                <option value="<?= $wilaya ?>" 
                                    <?= (isset($_POST['wilaya']) && $_POST['wilaya'] == $wilaya) ? 'selected' : '' ?>>
                                    <?= $wilaya ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- حالة المدرب -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-toggle-on"></i> حالة المدرب
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">حالة الحساب</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   value="1" <?= (!isset($_POST['is_active']) || $_POST['is_active'] == '1') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">نشط</label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">متاح للتدريب</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="is_available" name="is_available" 
                                   value="1" <?= (!isset($_POST['is_available']) || $_POST['is_available'] == '1') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_available">متاح</label>
                        </div>
                    </div>
                </div>

                <!-- الأزرار -->
                <div class="row mt-4">
                    <div class="col-12">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save me-2"></i> إضافة المدرب
                        </button>
                        <a href="coaches.php" class="btn-cancel me-2">
                            <i class="fas fa-times me-2"></i> إلغاء
                        </a>
                    </div>
                </div>
            </form>
        </div>

    </div>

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

        // ===== TOGGLE SWITCH LABELS =====
        document.querySelectorAll('.form-check-input[type="checkbox"]').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const label = this.closest('.form-check').querySelector('.form-check-label');
                if (this.checked) {
                    if (this.id === 'is_active') {
                        label.textContent = 'نشط';
                    } else if (this.id === 'is_available') {
                        label.textContent = 'متاح';
                    }
                } else {
                    if (this.id === 'is_active') {
                        label.textContent = 'غير نشط';
                    } else if (this.id === 'is_available') {
                        label.textContent = 'غير متاح';
                    }
                }
            });
        });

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