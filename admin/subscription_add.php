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
// جلب قائمة المستخدمين للإختيار
// ============================================================
$users = [];
try {
    $stmt = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name ASC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

// ============================================================
// معالجة إضافة اشتراك جديد
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $plan = $_POST['plan'] ?? 'free';
    $price = (float)($_POST['price'] ?? 0);
    $start_date = $_POST['start_date'] ?? date('Y-m-d H:i:s');
    $end_date = $_POST['end_date'] ?? null;
    $payment_method = $_POST['payment_method'] ?? null;
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // التحقق من صحة البيانات
    if ($user_id <= 0) {
        $errors[] = 'يرجى اختيار مستخدم';
    }

    if (!in_array($plan, ['free', 'premium', 'elite'])) {
        $errors[] = 'الخطة غير صحيحة';
    }

    if ($price < 0) {
        $errors[] = 'السعر يجب أن يكون أكبر من أو يساوي 0';
    }

    if (empty($start_date)) {
        $errors[] = 'تاريخ البدء مطلوب';
    }

    // التحقق من عدم وجود اشتراك نشط للمستخدم
    if ($user_id > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM subscriptions 
                WHERE user_id = ? AND is_active = 1
            ");
            $stmt->execute([$user_id]);
            if ($stmt->fetch()) {
                $errors[] = 'هذا المستخدم لديه اشتراك نشط بالفعل';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في التحقق من الاشتراكات';
        }
    }

    // إذا لم توجد أخطاء، قم بإضافة الاشتراك
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (
                    user_id, plan, price, start_date, end_date, 
                    payment_method, transaction_id, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id, $plan, $price, $start_date, $end_date,
                $payment_method, $transaction_id, $is_active
            ]);

            $subscriptionId = $pdo->lastInsertId();
            $_SESSION['success_message'] = 'تم إضافة الاشتراك بنجاح';
            $success = true;

            // تسجيل النشاط
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO activities (user_id, action, type, description) 
                    VALUES (?, ?, 'payment', ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'إضافة اشتراك جديد',
                    'تم إضافة اشتراك ' . $plan . ' للمستخدم ID: ' . $user_id
                ]);
            } catch (PDOException $e) {}

            // إعادة تعيين النموذج
            $_POST = [];

        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ أثناء إضافة الاشتراك: ' . $e->getMessage();
        }
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getPlanLabel($plan) {
    $labels = [
        'free' => 'مجاني',
        'premium' => 'مميز',
        'elite' => 'النخبة'
    ];
    return $labels[$plan] ?? $plan;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة اشتراك جديد | FitArabia</title>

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

        .plan-preview {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-top: 10px;
        }

        .plan-preview .plan-name {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .plan-preview .plan-price {
            font-size: 1.3rem;
            font-weight: 800;
            color: #4caf50;
        }

        .plan-preview .plan-desc {
            color: #94a3b8;
            font-size: 0.85rem;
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
        <a href="users.php" class="nav-item">
            <i class="fas fa-users"></i> المستخدمين
        </a>
        <a href="coaches.php" class="nav-item">
            <i class="fas fa-users-cog"></i> المدربين
        </a>
        <a href="teachers.php" class="nav-item">
            <i class="fas fa-chalkboard-teacher"></i> المدرسين
        </a>
        <a href="subscriptions.php" class="nav-item active">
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
                    <h2>إضافة اشتراك جديد</h2>
                    <p>إضافة اشتراك جديد لأحد المستخدمين</p>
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
                <i class="fas fa-check-circle me-2"></i> تم إضافة الاشتراك بنجاح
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

        <!-- ===== FORM ===== -->
        <div class="form-container">
            <form method="POST" action="">
                <div class="row">
                    <!-- اختيار المستخدم -->
                    <div class="col-md-6 mb-3">
                        <label for="user_id" class="form-label">المستخدم *</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">-- اختر مستخدم --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= $user['id'] ?>" 
                                    <?= (isset($_POST['user_id']) && $_POST['user_id'] == $user['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- الخطة -->
                    <div class="col-md-6 mb-3">
                        <label for="plan" class="form-label">الخطة *</label>
                        <select class="form-select" id="plan" name="plan" required>
                            <option value="free" <?= (isset($_POST['plan']) && $_POST['plan'] == 'free') ? 'selected' : '' ?>>مجاني</option>
                            <option value="premium" <?= (isset($_POST['plan']) && $_POST['plan'] == 'premium') ? 'selected' : '' ?>>مميز</option>
                            <option value="elite" <?= (isset($_POST['plan']) && $_POST['plan'] == 'elite') ? 'selected' : '' ?>>النخبة</option>
                        </select>
                    </div>

                    <!-- السعر -->
                    <div class="col-md-6 mb-3">
                        <label for="price" class="form-label">السعر (DA)</label>
                        <input type="number" class="form-control" id="price" name="price" 
                               value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '0' ?>"
                               step="0.01" min="0">
                    </div>

                    <!-- طريقة الدفع -->
                    <div class="col-md-6 mb-3">
                        <label for="payment_method" class="form-label">طريقة الدفع</label>
                        <select class="form-select" id="payment_method" name="payment_method">
                            <option value="">-- اختر --</option>
                            <option value="credit_card" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'credit_card') ? 'selected' : '' ?>>بطاقة ائتمان</option>
                            <option value="paypal" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'paypal') ? 'selected' : '' ?>>باي بال</option>
                            <option value="bank_transfer" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'bank_transfer') ? 'selected' : '' ?>>تحويل بنكي</option>
                            <option value="cash" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : '' ?>>نقدي</option>
                            <option value="cib" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cib') ? 'selected' : '' ?>>CIB</option>
                            <option value="edahabia" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'edahabia') ? 'selected' : '' ?>>إدahabia</option>
                        </select>
                    </div>

                    <!-- تاريخ البدء -->
                    <div class="col-md-6 mb-3">
                        <label for="start_date" class="form-label">تاريخ البدء *</label>
                        <input type="datetime-local" class="form-control" id="start_date" name="start_date" 
                               value="<?= isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : date('Y-m-d\TH:i') ?>"
                               required>
                    </div>

                    <!-- تاريخ الانتهاء -->
                    <div class="col-md-6 mb-3">
                        <label for="end_date" class="form-label">تاريخ الانتهاء</label>
                        <input type="datetime-local" class="form-control" id="end_date" name="end_date" 
                               value="<?= isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : '' ?>">
                        <small class="text-muted">اتركه فارغاً إذا كان غير محدد</small>
                    </div>

                    <!-- رقم المعاملة -->
                    <div class="col-md-6 mb-3">
                        <label for="transaction_id" class="form-label">رقم المعاملة</label>
                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                               value="<?= isset($_POST['transaction_id']) ? htmlspecialchars($_POST['transaction_id']) : '' ?>"
                               placeholder="رقم المعاملة أو الإيصال">
                    </div>

                    <!-- الحالة -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">حالة الاشتراك</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   value="1" <?= (!isset($_POST['is_active']) || $_POST['is_active'] == '1') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">نشط</label>
                        </div>
                    </div>

                    <!-- معاينة الخطة -->
                    <div class="col-12 mb-3">
                        <div class="plan-preview" id="planPreview">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="plan-name" id="planName">مجاني</div>
                                    <div class="plan-desc" id="planDesc">الخطة الأساسية مع ميزات محدودة</div>
                                </div>
                                <div class="plan-price" id="planPrice">0 DA</div>
                            </div>
                        </div>
                    </div>

                    <!-- الأزرار -->
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save me-2"></i> إضافة الاشتراك
                        </button>
                        <a href="subscriptions.php" class="btn-cancel me-2">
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

        // ===== PLAN PREVIEW =====
        const planSelect = document.getElementById('plan');
        const planName = document.getElementById('planName');
        const planDesc = document.getElementById('planDesc');
        const planPrice = document.getElementById('planPrice');

        const plans = {
            free: {
                name: 'مجاني',
                desc: 'الخطة الأساسية مع ميزات محدودة',
                price: '0 DA'
            },
            premium: {
                name: 'مميز',
                desc: 'ميزات متقدمة ودعم الأولوية',
                price: '2999 DA'
            },
            elite: {
                name: 'النخبة',
                desc: 'جميع الميزات المتاحة + دعم 24/7',
                price: '4999 DA'
            }
        };

        function updatePlanPreview() {
            const plan = planSelect.value;
            const data = plans[plan] || plans.free;
            planName.textContent = data.name;
            planDesc.textContent = data.desc;
            planPrice.textContent = data.price;
        }

        planSelect.addEventListener('change', updatePlanPreview);
        updatePlanPreview();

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