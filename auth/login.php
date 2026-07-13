<?php
session_start();
require_once '../config/database.php';

// إذا كان المستخدم مسجل الدخول بالفعل، توجيهه للوحة التحكم المناسبة
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'user';
    $redirectMap = [
        'user' => '../user/dashboard.php',
        'teacher' => '../teacher/dashboard.php',
        'coach' => '../coach/dashboard.php',
        'admin' => '../admin/dashboard.php'
    ];
    header("Location: " . ($redirectMap[$role] ?? '../user/dashboard.php'));
    exit();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'الرجاء إدخال البريد الإلكتروني وكلمة المرور';
    } else {
        try {
            // البحث عن المستخدم بالبريد الإلكتروني
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND is_active = 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // تحديث آخر تسجيل دخول
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                $updateStmt->execute(['id' => $user['id']]);

                // تخزين بيانات المستخدم في الجلسة
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_gender'] = $user['gender'];

                // إذا اختار "تذكرني"، إنشاء كوكي
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    // تخزين التوكن في قاعدة البيانات
                    $tokenStmt = $pdo->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
                    $tokenStmt->execute(['token' => $token, 'id' => $user['id']]);
                    
                    // إنشاء كوكي صالح لمدة 30 يوماً
                    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
                }

                // تسجيل النشاط
                try {
                    $activityStmt = $pdo->prepare("
                        INSERT INTO activities (user_id, action, type, ip_address, created_at) 
                        VALUES (:user_id, 'تسجيل الدخول', 'attendance', :ip, NOW())
                    ");
                    $activityStmt->execute([
                        'user_id' => $user['id'],
                        'ip' => $_SERVER['REMOTE_ADDR'] ?? null
                    ]);
                } catch (Exception $e) {
                    // تجاهل خطأ تسجيل النشاط
                }

                // توجيه المستخدم حسب دوره
                $redirectMap = [
                    'user' => '../user/dashboard.php',
                    'teacher' => '../teacher/dashboard.php',
                    'coach' => '../coach/dashboard.php',
                    'admin' => '../admin/dashboard.php'
                ];
                
                header("Location: " . ($redirectMap[$user['role']] ?? '../user/dashboard.php'));
                exit();
            } else {
                $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }
        } catch (PDOException $e) {
            $error = 'حدث خطأ في النظام، الرجاء المحاولة مرة أخرى';
        }
    }
}

// عرض رسالة نجاح تسجيل الخروج
$logoutMessage = '';
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $logoutMessage = '<div class="alert alert-custom alert-custom-success">
        <i class="fas fa-check-circle"></i> تم تسجيل الخروج بنجاح
    </div>';
}

// عرض رسالة نجاح التسجيل
$registerMessage = '';
if (isset($_GET['registered']) && $_GET['registered'] === 'success') {
    $registerMessage = '<div class="alert alert-custom alert-custom-success">
        <i class="fas fa-check-circle"></i> تم إنشاء الحساب بنجاح، يمكنك الآن تسجيل الدخول
    </div>';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | FitArabia</title>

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
            top: -8%;
            right: -3%;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.10) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: absolute;
            bottom: -8%;
            left: -3%;
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.07) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(6px);
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.35);
            transition: transform 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.06);
            position: relative;
            z-index: 2;
            width: 100%;
        }

        .login-card:hover {
            transform: scale(1.002);
        }

        .left-side {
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

        .left-side::after {
            content: '';
            position: absolute;
            top: -30%;
            right: -20%;
            width: 280px;
            height: 280px;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.10) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .logo-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border: 2px solid rgba(255, 255, 255, 0.10);
            transition: 0.3s;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .logo-circle i {
            font-size: 3.5rem;
            color: #86efac;
            filter: drop-shadow(0 4px 12px rgba(16, 185, 129, 0.3));
        }

        .left-side h2 {
            font-weight: 900;
            font-size: 2.2rem;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #86efac, #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 4px;
        }

        .left-side .subtitle {
            color: #b0d9b0;
            font-weight: 400;
            font-size: 0.95rem;
            margin-bottom: 18px;
        }

        .left-side hr {
            border-color: rgba(255, 255, 255, 0.06);
            margin: 16px 0;
            width: 60px;
            margin-left: auto;
            margin-right: auto;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px 0;
            font-weight: 400;
            color: #d1e7d1;
            font-size: 0.92rem;
            justify-content: center;
        }

        .feature-item i {
            color: #4ade80;
            width: 22px;
            font-size: 0.9rem;
        }

        /* right panel */
        .right-panel {
            padding: 40px 45px;
            background: #ffffff;
        }

        .right-panel .form-title {
            font-weight: 800;
            color: #0b1e2b;
            font-size: 2rem;
            letter-spacing: -0.3px;
            margin-bottom: 2px;
        }

        .right-panel .form-subtitle {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 28px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3a4a;
            margin-bottom: 4px;
        }

        .form-control {
            height: 52px;
            border-radius: 16px;
            border: 1px solid #e6edf2;
            background: #f9fbfd;
            padding: 0 18px;
            font-size: 0.95rem;
            transition: 0.2s;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.01);
        }

        .form-control:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12);
            background: #ffffff;
        }

        .btn-login {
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

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 35px rgba(22, 163, 74, 0.35);
            background: linear-gradient(145deg, #15803d, #0d6b2b);
            color: white;
        }

        .btn-login i {
            margin-left: 8px;
        }

        .form-check-input {
            border-radius: 6px;
            border: 1.5px solid #cbd5e1;
            width: 18px;
            height: 18px;
            margin-top: 2px;
        }

        .form-check-input:checked {
            background-color: #16a34a;
            border-color: #16a34a;
        }

        .form-check-label {
            font-size: 0.9rem;
            color: #334155;
            margin-right: 6px;
        }

        .forgot-link {
            color: #16a34a;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.2s;
            border-bottom: 2px solid transparent;
        }

        .forgot-link:hover {
            color: #0d6b2b;
            border-bottom-color: #16a34a;
        }

        .register-link {
            color: #1e3a4a;
            font-weight: 500;
        }

        .register-link a {
            color: #16a34a;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
            border-bottom: 2px solid transparent;
        }

        .register-link a:hover {
            color: #0d6b2b;
            border-bottom-color: #16a34a;
        }

        .btn-outline-home {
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

        .btn-outline-home:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .btn-outline-home i {
            margin-left: 6px;
        }

        hr.divider {
            border-color: #e9edf2;
            margin: 22px 0 18px;
        }

        /* Alert */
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

        .alert-custom .fa-exclamation-circle {
            margin-left: 8px;
        }

        /* responsive */
        @media (max-width: 992px) {
            .left-side {
                padding: 30px 20px;
                border-radius: 40px 40px 0 0;
            }

            .right-panel {
                padding: 30px 24px;
            }

            .right-panel .form-title {
                font-size: 1.7rem;
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 15px;
            }

            .login-card {
                border-radius: 28px;
            }

            .left-side {
                padding: 24px 16px;
            }

            .logo-circle {
                width: 80px;
                height: 80px;
            }

            .logo-circle i {
                font-size: 2.8rem;
            }

            .right-panel {
                padding: 24px 16px;
            }

            .form-control {
                height: 46px;
                font-size: 0.9rem;
            }

            .btn-login {
                height: 48px;
                font-size: 1rem;
            }

            .right-panel .form-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">

                <div class="login-card">

                    <div class="row g-0">

                        <!-- Left Side (Branding) -->
                        <div class="col-md-5 left-side text-center">

                            <div class="logo-circle">
                                <i class="fas fa-dumbbell"></i>
                            </div>

                            <h2>FitArabia</h2>
                            <p class="subtitle">منصة اللياقة الذكية المدعومة بالذكاء الاصطناعي</p>

                            <hr>

                            <div class="feature-item">
                                <i class="fas fa-check-circle"></i> برامج تدريبية مخصصة
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-check-circle"></i> نظام غذائي ذكي
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-check-circle"></i> تحليل الجسم بالصور
                            </div>

                        </div>

                        <!-- Right Side (Form) -->
                        <div class="col-md-7 right-panel">

                            <div class="text-center mb-3">
                                <h2 class="form-title">تسجيل الدخول</h2>
                                <p class="form-subtitle">قم بتسجيل الدخول إلى حسابك</p>
                            </div>

                            <!-- عرض رسائل -->
                            <?= $logoutMessage ?>
                            <?= $registerMessage ?>

                            <!-- عرض رسائل الخطأ -->
                            <?php if ($error): ?>
                                <div class="alert alert-custom alert-custom-danger">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="">

                                <div class="mb-3">
                                    <label class="form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="form-control"
                                           placeholder="example@gmail.com" value="<?= htmlspecialchars($email) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور</label>
                                    <input type="password" name="password" class="form-control"
                                           placeholder="********" required>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="rememberMe" name="remember">
                                        <label class="form-check-label" for="rememberMe">تذكرني</label>
                                    </div>
                                    <a href="forgot-password.php" class="forgot-link">نسيت كلمة المرور؟</a>
                                </div>

                                <button type="submit" class="btn btn-login w-100">
                                    <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                                </button>

                            </form>

                            <div class="register-link text-center mt-4">
                                ليس لديك حساب؟
                                <a href="register.php">إنشاء حساب جديد</a>
                            </div>

                            <hr class="divider">

                            <div class="text-center">
                                <a href="../index.php" class="btn-outline-home">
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