<?php
session_start();
require_once '../config/database.php';

// إذا كان المستخدم مسجل الدخول بالفعل
if (isset($_SESSION['user_id'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // جلب البيانات وتنظيفها
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? 'male';
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $role = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // التحقق من الحقول المطلوبة
    if (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($confirmPassword)) {
        $error = 'الرجاء ملء جميع الحقول المطلوبة';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح';
    } elseif ($password !== $confirmPassword) {
        $error = 'كلمة المرور وتأكيدها غير متطابقتين';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } else {
        try {
            // التحقق من وجود البريد الإلكتروني مسبقاً
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'البريد الإلكتروني مسجل بالفعل';
            } else {
                // تشفير كلمة المرور
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // إدراج المستخدم الجديد
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, phone, gender, role, password, created_at)
                    VALUES (:full_name, :email, :phone, :gender, :role, :password, NOW())
                ");
                
                $result = $stmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'role' => $role,
                    'password' => $hashedPassword
                ]);
                
                if ($result) {
                    $userId = $pdo->lastInsertId();
                    
                    // ✅ رسالة نجاح حسب نوع الحساب
                    $roleMessages = [
                        'user' => '🎉 تم إنشاء حسابك بنجاح! مرحباً بك في منصة FitArabia',
                        'teacher' => '🎉 تم إنشاء حساب الأستاذ بنجاح! يمكنك الآن إدارة طلابك وفصولك',
                        'coach' => '🎉 تم إنشاء حساب المدرب بنجاح! يمكنك الآن إدارة فريقك ولاعبيك',
                        'admin' => '🎉 تم إنشاء حساب المدير بنجاح! يمكنك الآن إدارة المنصة بالكامل'
                    ];
                    
                    $success = $roleMessages[$role] ?? '🎉 تم إنشاء حسابك بنجاح!';
                    
                    // تسجيل الدخول تلقائياً
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_name'] = $fullName;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_role'] = $role;
                    
                    // ✅ عرض رسالة النجاح قبل التوجيه (مع تأخير)
                    // سيتم عرضها في الصفحة ثم التوجيه بعد 3 ثواني
                    $redirectUrl = [
                        'user' => '../user/dashboard.php',
                        'teacher' => '../teacher/dashboard.php',
                        'coach' => '../coach/dashboard.php',
                        'admin' => '../admin/dashboard.php'
                    ][$role] ?? '../user/dashboard.php';
                    
                    // تخزين رسالة النجاح في الجلسة لعرضها في لوحة التحكم
                    $_SESSION['registration_success'] = $success;
                    
                    // توجيه المستخدم بعد 3 ثواني (سيتم عن طريق meta refresh)
                    $autoRedirect = true;
                    $redirectUrlFinal = $redirectUrl;
                } else {
                    $error = 'حدث خطأ في النظام، الرجاء المحاولة مرة أخرى';
                }
            }
        } catch (PDOException $e) {
            $error = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Google Font (Tajawal) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Tajawal', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
            background: linear-gradient(145deg, #0b1a2e 0%, #1a2f3f 50%, #0f2a1f 100%);
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: -10%;
            right: -5%;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: absolute;
            bottom: -10%;
            left: -5%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(6px);
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.35);
            transition: transform 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            z-index: 2;
            width: 100%;
        }

        .register-card:hover {
            transform: scale(1.003);
        }

        .left-panel {
            background: linear-gradient(165deg, #0d2e1a, #0f3d20, #1a4a2a);
            padding: 45px 30px;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .left-panel::after {
            content: '';
            position: absolute;
            top: -30%;
            right: -20%;
            width: 280px;
            height: 280px;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .logo-wrapper {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border: 2px solid rgba(255, 255, 255, 0.15);
            transition: 0.3s;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .logo-wrapper i {
            font-size: 3.2rem;
            color: #86efac;
            filter: drop-shadow(0 4px 12px rgba(16, 185, 129, 0.3));
        }

        .left-panel h2 {
            font-weight: 900;
            font-size: 2.2rem;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #86efac, #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 6px;
        }

        .left-panel .subtitle {
            color: #b0d9b0;
            font-weight: 400;
            font-size: 1rem;
            margin-bottom: 20px;
        }

        .left-panel hr {
            border-color: rgba(255, 255, 255, 0.08);
            margin: 18px 0;
            width: 60px;
            margin-left: auto;
            margin-right: auto;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 0;
            font-weight: 400;
            color: #d1e7d1;
            font-size: 0.95rem;
            justify-content: center;
        }

        .feature-item i {
            color: #4ade80;
            width: 22px;
            font-size: 0.9rem;
        }

        .right-panel {
            padding: 40px 45px;
            background: #ffffff;
        }

        .right-panel .form-title {
            font-weight: 800;
            color: #0b1e2b;
            font-size: 1.9rem;
            letter-spacing: -0.3px;
            margin-bottom: 25px;
            position: relative;
        }

        .right-panel .form-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            right: 50%;
            transform: translateX(50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, #16a34a, #4ade80);
            border-radius: 8px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3a4a;
            margin-bottom: 4px;
        }

        .form-control,
        .form-select {
            height: 52px;
            border-radius: 16px;
            border: 1px solid #e6edf2;
            background: #f9fbfd;
            padding: 0 18px;
            font-size: 0.95rem;
            transition: 0.2s;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.01);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12);
            background: #ffffff;
        }

        .btn-register {
            height: 56px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1.1rem;
            background: linear-gradient(145deg, #16a34a, #15803d);
            border: none;
            color: white;
            transition: 0.25s;
            box-shadow: 0 8px 24px rgba(22, 163, 74, 0.25);
            letter-spacing: 0.3px;
        }

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 35px rgba(22, 163, 74, 0.35);
            background: linear-gradient(145deg, #15803d, #0d6b2b);
            color: white;
        }

        .btn-register i {
            margin-left: 8px;
        }

        .form-check-input {
            border-radius: 6px;
            border: 1.5px solid #cbd5e1;
            width: 20px;
            height: 20px;
            margin-top: 2px;
        }

        .form-check-input:checked {
            background-color: #16a34a;
            border-color: #16a34a;
        }

        .form-check-label {
            font-size: 0.9rem;
            color: #334155;
            margin-right: 8px;
        }

        .login-link {
            color: #1e3a4a;
            font-weight: 500;
        }

        .login-link a {
            color: #16a34a;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
            border-bottom: 2px solid transparent;
        }

        .login-link a:hover {
            color: #0d6b2b;
            border-bottom-color: #16a34a;
        }

        .btn-back-home {
            border: 1.5px solid #e2e8f0;
            border-radius: 50px;
            padding: 0.6rem 1.8rem;
            font-weight: 600;
            color: #475569;
            transition: 0.2s;
            background: transparent;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn-back-home:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .btn-back-home i {
            margin-left: 6px;
        }

        hr.divider {
            border-color: #e9edf2;
            margin: 20px 0;
        }

        .alert-custom {
            border-radius: 16px;
            padding: 14px 20px;
            margin-bottom: 20px;
            border: none;
        }

        .alert-custom-danger {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-custom-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        /* ✅ إضافة أنيميشن لرسالة النجاح */
        .success-animation {
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ✅ إضافة أيقونات حسب نوع الحساب */
        .role-icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
        }

        @media (max-width: 992px) {
            .left-panel {
                padding: 30px 20px;
                border-radius: 40px 40px 0 0;
            }

            .right-panel {
                padding: 30px 24px;
            }

            .right-panel .form-title {
                font-size: 1.6rem;
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 15px;
            }

            .register-card {
                border-radius: 28px;
            }

            .left-panel {
                padding: 24px 16px;
            }

            .logo-wrapper {
                width: 76px;
                height: 76px;
            }

            .logo-wrapper i {
                font-size: 2.4rem;
            }

            .right-panel {
                padding: 24px 16px;
            }

            .form-control,
            .form-select {
                height: 46px;
                font-size: 0.9rem;
            }

            .btn-register {
                height: 48px;
                font-size: 1rem;
            }
        }
    </style>

    <?php if (isset($autoRedirect) && $autoRedirect): ?>
    <!-- ✅ التوجيه التلقائي بعد 3 ثواني -->
    <meta http-equiv="refresh" content="3;url=<?= $redirectUrlFinal ?>">
    <?php endif; ?>
</head>

<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">

                <div class="register-card">

                    <div class="row g-0">

                        <!-- Left Panel (Branding) -->
                        <div class="col-md-4 left-panel text-center">

                            <div class="logo-wrapper">
                                <i class="fas fa-dumbbell"></i>
                            </div>

                            <h2>FitArabia</h2>
                            <p class="subtitle">منصة عربية ذكية للصحة والرياضة</p>

                            <hr>

                            <div class="feature-item">
                                <i class="fas fa-futbol"></i> برامج تدريب احترافية
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-utensils"></i> أنظمة غذائية ذكية
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-chart-line"></i> متابعة التقدم
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-brain"></i> ذكاء اصطناعي
                            </div>

                        </div>

                        <!-- Right Panel (Form) -->
                        <div class="col-md-8 right-panel">

                            <h2 class="form-title text-center">
                                إنشاء حساب جديد
                            </h2>

                            <!-- عرض رسائل الخطأ -->
                            <?php if ($error): ?>
                                <div class="alert alert-custom alert-custom-danger">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>

                            <!-- ✅ عرض رسالة النجاح مع أيقونة حسب نوع الحساب -->
                            <?php if ($success): ?>
                                <div class="alert alert-custom alert-custom-success success-animation text-center">
                                    <?php 
                                    // أيقونة حسب نوع الحساب
                                    $roleIcons = [
                                        'user' => '👤',
                                        'teacher' => '🏫',
                                        'coach' => '⚽',
                                        'admin' => '👑'
                                    ];
                                    $icon = $roleIcons[$_SESSION['user_role'] ?? 'user'] ?? '🎉';
                                    ?>
                                    <span class="role-icon"><?= $icon ?></span>
                                    <strong style="font-size: 1.1rem;"><?= htmlspecialchars($success) ?></strong>
                                    <br>
                                    <small class="text-muted" style="display: block; margin-top: 8px;">
                                        <i class="fas fa-arrow-left"></i> جاري توجيهك إلى لوحة التحكم ...
                                    </small>
                                    <div class="mt-2">
                                        <div class="spinner-border spinner-border-sm text-success" role="status">
                                            <span class="visually-hidden">جاري التحميل...</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- ✅ إخفاء النموذج عند نجاح التسجيل -->
                            <form method="POST" action="" <?= $success ? 'style="display:none;"' : '' ?>>

                                <div class="row g-3">

                                    <div class="col-md-12">
                                        <label class="form-label">الاسم الكامل</label>
                                        <input type="text" name="full_name" class="form-control"
                                               placeholder="أدخل اسمك الكامل" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">البريد الإلكتروني</label>
                                        <input type="email" name="email" class="form-control"
                                               placeholder="example@gmail.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">رقم الهاتف</label>
                                        <input type="text" name="phone" class="form-control"
                                               placeholder="0555123456" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">الجنس</label>
                                        <select name="gender" class="form-select" required>
                                            <option value="">اختر الجنس</option>
                                            <option value="male" <?= ($_POST['gender'] ?? '') === 'male' ? 'selected' : '' ?>>👨 ذكر</option>
                                            <option value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'selected' : '' ?>>👩 أنثى</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">العمر</label>
                                        <input type="number" name="age" min="10" max="100" class="form-control"
                                               placeholder="مثال: 25" value="<?= htmlspecialchars($_POST['age'] ?? '') ?>">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">نوع الحساب</label>
                                        <select name="role" class="form-select" required>
                                            <option value="user" <?= ($_POST['role'] ?? '') === 'user' ? 'selected' : '' ?>>👤 مستخدم عادي</option>
                                            <option value="teacher" <?= ($_POST['role'] ?? '') === 'teacher' ? 'selected' : '' ?>>🏫 أستاذ رياضة</option>
                                            <option value="coach" <?= ($_POST['role'] ?? '') === 'coach' ? 'selected' : '' ?>>⚽ مدرب رياضي</option>
                                        </select>
                                        <small class="text-muted">يمكن تغيير هذا لاحقاً من قبل المدير</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">كلمة المرور</label>
                                        <input type="password" name="password" class="form-control"
                                               placeholder="********" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">تأكيد كلمة المرور</label>
                                        <input type="password" name="confirm_password" class="form-control"
                                               placeholder="********" required>
                                    </div>

                                </div>

                                <div class="form-check mt-3 mb-3">
                                    <input class="form-check-input" type="checkbox" required>
                                    <label class="form-check-label">
                                        أوافق على <a href="#" target="_blank">الشروط والأحكام</a> و <a href="#" target="_blank">سياسة الخصوصية</a>
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-register w-100">
                                    <i class="fas fa-user-plus"></i> إنشاء الحساب
                                </button>

                            </form>

                            <div class="login-link text-center mt-4" <?= $success ? 'style="display:none;"' : '' ?>>
                                لديك حساب بالفعل؟
                                <a href="login.php">تسجيل الدخول</a>
                            </div>

                            <hr class="divider" <?= $success ? 'style="display:none;"' : '' ?>>

                            <div class="text-center" <?= $success ? 'style="display:none;"' : '' ?>>
                                <a href="../index.php" class="btn-back-home">
                                    <i class="fas fa-home"></i> العودة للرئيسية
                                </a>
                            </div>

                        </div>

                    </div>

                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>