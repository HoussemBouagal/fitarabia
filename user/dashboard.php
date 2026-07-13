<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// جلب بيانات المستخدم من قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: ../auth/login.php");
        exit();
    }
    
    // إعداد البيانات للعرض
    $userData = [
        "firstName" => $user['first_name'] ?? $user['full_name'] ?? 'مستخدم',
        "lastName" => $user['last_name'] ?? '',
        "gender" => $user['gender'] ?? 'male',
        "stats" => [
            "workouts" => $user['total_workouts'] ?? 0,
            "calories" => $user['total_calories'] ?? 0,
            "minutes" => $user['total_minutes'] ?? 0,
            "streak" => $user['streak'] ?? 0
        ]
    ];
    
} catch (PDOException $e) {
    // في حالة وجود خطأ، استخدام بيانات احتياطية
    $userData = [
        "firstName" => "مستخدم",
        "lastName" => "",
        "gender" => "male",
        "stats" => [
            "workouts" => 0,
            "calories" => 0,
            "minutes" => 0,
            "streak" => 0
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | FitArabia</title>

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
            background: #f0f4f9;
            min-height: 100vh;
            padding: 0;
            position: relative;
        }

        /* Sidebar */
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

        /* Main content */
        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
        }

        /* Top bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
        }

        .top-bar .page-title h2 {
            font-weight: 800;
            color: #0b1e2b;
            margin: 0;
            font-size: 1.8rem;
        }

        .top-bar .page-title p {
            color: #64748b;
            margin: 0;
            font-size: 0.9rem;
        }

        .top-bar .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .top-bar .header-actions .btn-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: white;
            border: 1px solid #e9edf2;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            transition: 0.2s;
            text-decoration: none;
        }

        .top-bar .header-actions .btn-icon:hover {
            background: #f8fafc;
            border-color: #2d8f47;
            color: #2d8f47;
        }

        /* Cards */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 22px 24px;
            border: 1px solid #eef2f6;
            transition: 0.25s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04);
        }

        .stat-card .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
        }

        .stat-card .stat-icon.green {
            background: #e8f5e9;
            color: #2d8f47;
        }

        .stat-card .stat-icon.blue {
            background: #e3f2fd;
            color: #1565c0;
        }

        .stat-card .stat-icon.orange {
            background: #fff3e0;
            color: #e65100;
        }

        .stat-card .stat-icon.purple {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .stat-card .stat-number {
            font-size: 2.2rem;
            font-weight: 900;
            color: #0b1e2b;
            margin: 0;
            line-height: 1.2;
        }

        .stat-card .stat-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            margin: 0;
        }

        /* Welcome card */
        .welcome-card {
            background: linear-gradient(145deg, #0b1e2b, #162d3f);
            border-radius: 24px;
            padding: 32px 36px;
            color: white;
            position: relative;
            overflow: hidden;
            border: none;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(45, 143, 71, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .welcome-card .greeting {
            color: #4ade80;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .welcome-card h2 {
            font-weight: 800;
            font-size: 1.8rem;
            margin: 4px 0 8px;
        }

        .welcome-card p {
            color: #8a9bb5;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .btn-ai {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border: none;
            border-radius: 60px;
            padding: 12px 32px;
            font-weight: 700;
            color: white;
            transition: 0.25s;
            box-shadow: 0 6px 24px rgba(45, 143, 71, 0.25);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-size: 1rem;
        }

        .btn-ai:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 35px rgba(45, 143, 71, 0.35);
            background: linear-gradient(145deg, #1f9e45, #34a853);
            color: white;
        }

        /* Action cards */
        .action-card {
            background: white;
            border-radius: 18px;
            padding: 24px 18px;
            text-align: center;
            border: 1px solid #eef2f6;
            text-decoration: none;
            color: #0b1e2b;
            transition: 0.25s;
            display: block;
            height: 100%;
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.06);
            border-color: #2d8f47;
            color: #0b1e2b;
        }

        .action-card .action-icon {
            font-size: 2.4rem;
            margin-bottom: 8px;
            display: block;
        }

        .action-card .action-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3a4a;
        }

        .action-card .action-desc {
            font-size: 0.75rem;
            color: #94a3b8;
            margin: 0;
        }

        /* Section title */
        .section-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #0b1e2b;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: #2d8f47;
        }

        /* Progress bar */
        .progress-custom {
            height: 8px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-custom .progress-bar-custom {
            height: 100%;
            background: linear-gradient(90deg, #1a8f3a, #4ade80);
            border-radius: 20px;
            transition: width 0.6s ease;
        }

        /* Hamburger menu (mobile) */
        .hamburger {
            display: none;
            background: white;
            border: 1px solid #e9edf2;
            border-radius: 14px;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #475569;
            cursor: pointer;
            transition: 0.2s;
        }

        .hamburger:hover {
            background: #f8fafc;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-overlay.open {
                display: block;
            }

            .main-content {
                margin-right: 0;
                padding: 20px;
            }

            .hamburger {
                display: flex;
            }

            .top-bar .page-title h2 {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 16px;
            }

            .welcome-card {
                padding: 24px 20px;
            }

            .welcome-card h2 {
                font-size: 1.4rem;
            }

            .stat-card .stat-number {
                font-size: 1.6rem;
            }

            .top-bar {
                flex-wrap: wrap;
                gap: 12px;
            }

            .top-bar .header-actions {
                width: 100%;
                justify-content: flex-start;
            }
        }
    </style>
</head>

<body>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo-icon">💪</div>
            <h3>FitArabia</h3>
            <small>منصة اللياقة الذكية</small>
        </div>

        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="workouts.php" class="nav-item">
            <i class="fas fa-dumbbell"></i> تمارين
        </a>
        <a href="nutrition.php" class="nav-item">
            <i class="fas fa-utensils"></i> تغذية
        </a>
        <a href="progress.php" class="nav-item">
            <i class="fas fa-chart-line"></i> التقدم
        </a>
        <a href="analysis.php" class="nav-item">
            <i class="fas fa-robot"></i> تحليل الجسم
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i> الملف الشخصي
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i> الإعدادات
        </a>

        <div class="user-profile">
            <div class="avatar"><?= $userData["gender"] === 'female' ? '👩' : '👤' ?></div>
            <div class="info">
                <p class="name"><?= htmlspecialchars($userData["firstName"] . " " . $userData["lastName"]) ?></p>
                <p class="role">مستخدم</p>
            </div>
            <a href="../auth/logout.php" style="color: #7a8aa3; text-decoration: none;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>لوحة التحكم</h2>
                    <p>مرحباً بك في منصة FitArabia</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="#" class="btn-icon" title="الإشعارات">
                    <i class="fas fa-bell"></i>
                </a>
                <a href="#" class="btn-icon" title="اللغة">
                    <i class="fas fa-globe"></i>
                </a>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="row g-4 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-dumbbell"></i></div>
                    <h3 class="stat-number"><?= $userData["stats"]["workouts"] ?></h3>
                    <p class="stat-label">إجمالي التمارين</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-fire"></i></div>
                    <h3 class="stat-number"><?= number_format($userData["stats"]["calories"]) ?></h3>
                    <p class="stat-label">سعرات حرارية</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
                    <h3 class="stat-number"><?= $userData["stats"]["minutes"] ?></h3>
                    <p class="stat-label">دقائق تدريب</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-crown"></i></div>
                    <h3 class="stat-number"><?= $userData["stats"]["streak"] ?> 🔥</h3>
                    <p class="stat-label">أيام متتالية</p>
                </div>
            </div>
        </div>

        <!-- Welcome + AI Coach -->
        <div class="welcome-card mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="greeting">👋 مرحباً بك</div>
                    <h2>ابدأ رحلتك الرياضية</h2>
                    <p>مع المدرب الذكي خططك مخصصة لك بناءً على أهدافك واحتياجاتك</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="ai-coach.php" class="btn-ai">
                        <i class="fas fa-robot"></i> المدرب الذكي
                    </a>
                </div>
            </div>
        </div>

        <!-- Body Analysis -->
        <div class="section-title">
            <i class="fas fa- scan"></i> تحليل الجسم
        </div>
        <div class="row g-3 mb-4">
            <div class="col-6">
                <a href="upload.php" class="action-card">
                    <span class="action-icon">📸</span>
                    <span class="action-label">رفع صورة</span>
                    <p class="action-desc">لتحليل الجسم بالذكاء الاصطناعي</p>
                </a>
            </div>
            <div class="col-6">
                <a href="results.php" class="action-card">
                    <span class="action-icon">📊</span>
                    <span class="action-label">عرض النتائج</span>
                    <p class="action-desc">شاهد تحليل جسمك المفصل</p>
                </a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-title">
            <i class="fas fa-bolt"></i> إجراءات سريعة
        </div>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <a href="workouts.php" class="action-card">
                    <span class="action-icon">🏋️</span>
                    <span class="action-label">تمارين</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="nutrition.php" class="action-card">
                    <span class="action-icon">🥗</span>
                    <span class="action-label">تغذية</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="progress.php" class="action-card">
                    <span class="action-icon">📈</span>
                    <span class="action-label">التقدم</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="profile.php" class="action-card">
                    <span class="action-icon">👤</span>
                    <span class="action-label">الملف الشخصي</span>
                </a>
            </div>
        </div>

        <!-- Daily Progress -->
        <div class="row">
            <div class="col-12">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span style="font-weight: 600; color: #0b1e2b;">
                            <i class="fas fa-calendar-day" style="color: #2d8f47; margin-left: 8px;"></i>
                            التقدم اليومي
                        </span>
                        <span style="color: #64748b; font-size: 0.9rem; font-weight: 600;">65%</span>
                    </div>
                    <div class="progress-custom">
                        <div class="progress-bar-custom" style="width: 65%;"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <small style="color: #94a3b8;">0%</small>
                        <small style="color: #94a3b8;">100%</small>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Sidebar toggle for mobile
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        // Close sidebar on window resize if open
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>