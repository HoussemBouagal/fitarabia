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

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'مدير';

// ============================================================
// إنشاء الجداول إذا لم تكن موجودة
// ============================================================
try {
    // جدول users (إذا لم يكن موجوداً)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            gender ENUM('male', 'female') DEFAULT 'male',
            role ENUM('user', 'coach', 'teacher', 'admin') DEFAULT 'user',
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // جدول subscriptions
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS subscriptions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            plan ENUM('free', 'premium', 'elite') DEFAULT 'free',
            price DECIMAL(10,2) DEFAULT 0,
            start_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            end_date DATETIME,
            is_active BOOLEAN DEFAULT TRUE,
            payment_method VARCHAR(50),
            transaction_id VARCHAR(100),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // جدول activities (إذا لم يكن موجوداً)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activities (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            action VARCHAR(255) NOT NULL,
            type ENUM('login', 'register', 'update', 'delete', 'payment', 'other') DEFAULT 'other',
            description TEXT,
            ip_address VARCHAR(45),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// جلب الإحصائيات
// ============================================================
$stats = [
    'total_users' => 0,
    'total_coaches' => 0,
    'total_teachers' => 0,
    'total_players' => 0,
    'total_students' => 0,
    'total_teams' => 0,
    'total_classes' => 0,
    'total_matches' => 0,
    'total_tests' => 0,
    'total_competitions' => 0,
    'total_subscriptions' => 0,
    'premium_subscriptions' => 0,
    'elite_subscriptions' => 0,
    'active_users' => 0,
    'today_registrations' => 0,
    'total_revenue' => 0
];

try {
    // إجمالي المستخدمين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المستخدمين النشطين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stats['active_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المدربين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM coaches");
    $stats['total_coaches'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المدرسين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers");
    $stats['total_teachers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // اللاعبين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM players");
    $stats['total_players'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // التلاميذ
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الفرق
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teams");
    $stats['total_teams'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الفصول
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes");
    $stats['total_classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المباريات
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM matches");
    $stats['total_matches'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الاختبارات
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tests");
    $stats['total_tests'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المنافسات
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM competitions");
    $stats['total_competitions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الإشتراكات
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN plan = 'premium' THEN 1 ELSE 0 END) as premium,
            SUM(CASE WHEN plan = 'elite' THEN 1 ELSE 0 END) as elite,
            SUM(price) as total_revenue
        FROM subscriptions WHERE is_active = 1
    ");
    $subResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_subscriptions'] = $subResult['total'] ?? 0;
    $stats['premium_subscriptions'] = $subResult['premium'] ?? 0;
    $stats['elite_subscriptions'] = $subResult['elite'] ?? 0;
    $stats['total_revenue'] = $subResult['total_revenue'] ?? 0;
    
    // تسجيلات اليوم
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
    $stats['today_registrations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
} catch (PDOException $e) {
    // في حالة عدم وجود جداول، استخدام بيانات افتراضية
    $stats = [
        'total_users' => 0,
        'total_coaches' => 0,
        'total_teachers' => 0,
        'total_players' => 0,
        'total_students' => 0,
        'total_teams' => 0,
        'total_classes' => 0,
        'total_matches' => 0,
        'total_tests' => 0,
        'total_competitions' => 0,
        'total_subscriptions' => 0,
        'premium_subscriptions' => 0,
        'elite_subscriptions' => 0,
        'active_users' => 0,
        'today_registrations' => 0,
        'total_revenue' => 0
    ];
}

// ============================================================
// جلب آخر النشاطات
// ============================================================
$recentActivities = [];

try {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name 
        FROM activities a
        JOIN users u ON a.user_id = u.id
        ORDER BY a.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentActivities = [];
}

// ============================================================
// جلب آخر المستخدمين المسجلين
// ============================================================
$recentUsers = [];

try {
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, role, is_active, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentUsers = [];
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function timeAgo($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'الآن';
    if ($diff < 3600) return floor($diff / 60) . ' دقيقة';
    if ($diff < 86400) return floor($diff / 3600) . ' ساعة';
    if ($diff < 604800) return floor($diff / 86400) . ' يوم';
    return formatDate($datetime);
}

function getRoleLabel($role) {
    $labels = [
        'user' => 'مستخدم',
        'teacher' => 'أستاذ',
        'coach' => 'مدرب',
        'admin' => 'مدير'
    ];
    return $labels[$role] ?? $role;
}

function getRoleBadge($role) {
    $badges = [
        'user' => '<span class="badge bg-secondary">مستخدم</span>',
        'teacher' => '<span class="badge bg-primary">أستاذ</span>',
        'coach' => '<span class="badge bg-success">مدرب</span>',
        'admin' => '<span class="badge bg-danger">مدير</span>'
    ];
    return $badges[$role] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getStatusBadge($isActive) {
    return $isActive 
        ? '<span class="badge bg-success">نشط</span>' 
        : '<span class="badge bg-danger">غير نشط</span>';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة المدير | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            color: #81c784;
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
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        /* ===== STATS CARDS ===== */
        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 12px;
        }

        .stat-card .stat-icon.green { background: rgba(76, 175, 80, 0.15); color: #4caf50; }
        .stat-card .stat-icon.blue { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .stat-card .stat-icon.orange { background: rgba(255, 152, 0, 0.15); color: #ff9800; }
        .stat-card .stat-icon.red { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .stat-card .stat-icon.purple { background: rgba(156, 39, 176, 0.15); color: #9c27b0; }
        .stat-card .stat-icon.teal { background: rgba(0, 150, 136, 0.15); color: #009688; }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 900;
            color: #f1f5f9;
            line-height: 1.2;
        }

        .stat-card .stat-label {
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .stat-card .stat-change {
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 4px;
            display: inline-block;
        }

        .stat-card .stat-change.positive { color: #4caf50; }
        .stat-card .stat-change.negative { color: #ef4444; }

        /* ===== WELCOME CARD ===== */
        .welcome-card {
            background: linear-gradient(145deg, #1a1a2e, #16213e);
            border-radius: 24px;
            padding: 32px 36px;
            color: white;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(220, 38, 38, 0.15);
            margin-bottom: 24px;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(220, 38, 38, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .welcome-card .greeting {
            color: #f87171;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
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

        /* ===== SECTION TITLE ===== */
        .section-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #f1f5f9;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i { color: #4caf50; }

        /* ===== ACTIVITY ITEM ===== */
        .activity-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 12px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
            margin-bottom: 6px;
            border: 1px solid transparent;
            transition: 0.2s;
        }

        .activity-item:hover { border-color: rgba(255, 255, 255, 0.05); }

        .activity-item .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .activity-item .activity-icon.login { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .activity-item .activity-icon.register { background: rgba(76, 175, 80, 0.15); color: #4caf50; }
        .activity-item .activity-icon.update { background: rgba(255, 152, 0, 0.15); color: #ff9800; }
        .activity-item .activity-icon.delete { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .activity-item .activity-icon.payment { background: rgba(0, 150, 136, 0.15); color: #009688; }

        .activity-item .activity-content { flex: 1; }
        .activity-item .activity-content .action { font-size: 0.85rem; color: #e2e8f0; }
        .activity-item .activity-content .user { font-size: 0.7rem; color: #94a3b8; }
        .activity-item .activity-content .time { font-size: 0.65rem; color: #64748b; }

        /* ===== USER ITEM ===== */
        .user-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
            margin-bottom: 4px;
            border: 1px solid transparent;
            transition: 0.2s;
        }

        .user-item:hover { border-color: rgba(255, 255, 255, 0.05); }

        .user-item .user-info { display: flex; align-items: center; gap: 10px; }
        .user-item .user-info .name { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .user-item .user-info .email { font-size: 0.7rem; color: #94a3b8; }

        /* ===== CHART ===== */
        .chart-container { position: relative; height: 200px; }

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
            .welcome-card { padding: 24px 20px; }
            .welcome-card h2 { font-size: 1.4rem; }
            .stat-card .stat-number { font-size: 1.6rem; }
            .header { flex-wrap: wrap; gap: 12px; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
            .user-item { flex-direction: column; align-items: stretch; gap: 4px; }
            .activity-item { padding: 8px 10px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); border-radius: 10px; }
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

        <a href="dashboard.php" class="nav-item active">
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
                    <h2>لوحة المدير</h2>
                    <p>إدارة المنصة والإشراف على جميع المستخدمين</p>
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

        <!-- ===== WELCOME CARD ===== -->
        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="greeting">👑 مرحباً، <?= htmlspecialchars($userName) ?></div>
                    <h2>مرحباً بك في لوحة إدارة المنصة</h2>
                    <p>تابع إحصائيات المنصة، المستخدمين، والإشتراكات من خلال لوحة التحكم الشاملة</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <span style="color: #f87171; font-size: 0.9rem;">
                        <?= date('l, d F Y') ?>
                    </span>
                    <div style="color: #94a3b8; font-size: 0.8rem; margin-top: 4px;">
                        👥 <?= $stats['total_users'] ?> مستخدم
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== STATS ROW ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?= $stats['total_users'] ?></div>
                    <div class="stat-label">إجمالي المستخدمين</div>
                    <span class="stat-change positive">● <?= $stats['active_users'] ?> نشط</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-user-plus"></i></div>
                    <div class="stat-number"><?= $stats['today_registrations'] ?></div>
                    <div class="stat-label">تسجيلات اليوم</div>
                    <span class="stat-change positive">📈 جديد</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-credit-card"></i></div>
                    <div class="stat-number"><?= $stats['total_subscriptions'] ?></div>
                    <div class="stat-label">إشتراكات نشطة</div>
                    <span class="stat-change positive">💰 <?= number_format($stats['total_revenue']) ?> DA</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-trophy"></i></div>
                    <div class="stat-number"><?= $stats['total_competitions'] + $stats['total_matches'] ?></div>
                    <div class="stat-label">المباريات والمنافسات</div>
                    <span class="stat-change">⚽ <?= $stats['total_matches'] ?> مباراة</span>
                </div>
            </div>
        </div>

        <!-- ===== QUICK STATS ===== -->
        <div class="row g-2 mb-4">
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#60a5fa;">🧑‍🏫 مدرسين</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_teachers'] ?></span>
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#4caf50;">🏋️ مدربين</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_coaches'] ?></span>
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#f59e0b;">🏃 لاعبين</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_players'] ?></span>
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#8b5cf6;">🎓 تلاميذ</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_students'] ?></span>
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#06b6d4;">🏆 فرق</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_teams'] ?></span>
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-card" style="padding: 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="color:#ec4899;">📚 فصول</span>
                        <span style="font-weight:700; color:#f1f5f9;"><?= $stats['total_classes'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== CHARTS ROW ===== -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-chart-pie"></i> توزيع الإشتراكات
                    </div>
                    <div class="chart-container">
                        <canvas id="subscriptionChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-chart-bar"></i> توزيع الأدوار
                    </div>
                    <div class="chart-container">
                        <canvas id="roleChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== RECENT ACTIVITIES & USERS ===== -->
        <div class="row g-3">
            <!-- النشاطات الأخيرة -->
            <div class="col-md-7">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-clock"></i> آخر النشاطات
                    </div>
                    <?php if (count($recentActivities) > 0): ?>
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?= $activity['type'] ?>">
                                    <i class="fas fa-<?= $activity['type'] === 'login' ? 'sign-in-alt' : ($activity['type'] === 'register' ? 'user-plus' : ($activity['type'] === 'update' ? 'pen' : ($activity['type'] === 'delete' ? 'trash' : 'info'))) ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="action"><?= htmlspecialchars($activity['action']) ?></div>
                                    <div class="user">👤 <?= htmlspecialchars($activity['full_name']) ?></div>
                                    <div class="time"><?= timeAgo($activity['created_at']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-secondary py-4">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            لا توجد نشاطات حالياً
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- آخر المستخدمين -->
            <div class="col-md-5">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-user-plus"></i> آخر المستخدمين
                    </div>
                    <?php if (count($recentUsers) > 0): ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.05);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <i class="fas fa-user" style="color:#94a3b8;font-size:0.8rem;"></i>
                                    </div>
                                    <div>
                                        <div class="name"><?= htmlspecialchars($user['full_name']) ?></div>
                                        <div class="email"><?= htmlspecialchars($user['email']) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= getRoleBadge($user['role']) ?>
                                    <?= getStatusBadge($user['is_active']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-secondary py-4">
                            <i class="fas fa-users fa-2x mb-2 d-block"></i>
                            لا يوجد مستخدمين مسجلين
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== FOOTER ===== -->
        <div class="text-center text-secondary mt-5 pt-3" style="border-top:1px solid rgba(255,255,255,0.05); font-size:0.8rem;">
            <i class="fas fa-heart" style="color:#ef4444;"></i> FitArabia &copy; <?= date('Y') ?> - جميع الحقوق محفوظة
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

        // ===== SUBSCRIPTION CHART (Pie) =====
        const subCtx = document.getElementById('subscriptionChart').getContext('2d');
        new Chart(subCtx, {
            type: 'doughnut',
            data: {
                labels: ['مجاني', 'مميز', 'النخبة'],
                datasets: [{
                    data: [
                        <?= $stats['total_subscriptions'] - $stats['premium_subscriptions'] - $stats['elite_subscriptions'] ?>,
                        <?= $stats['premium_subscriptions'] ?>,
                        <?= $stats['elite_subscriptions'] ?>
                    ],
                    backgroundColor: ['#64748b', '#3b82f6', '#f59e0b'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 12 },
                            padding: 16,
                            usePointStyle: true,
                            pointStyle: 'circle',
                        }
                    }
                },
                cutout: '70%',
            }
        });

        // ===== ROLE CHART (Bar) =====
        const roleCtx = document.getElementById('roleChart').getContext('2d');
        new Chart(roleCtx, {
            type: 'bar',
            data: {
                labels: ['مستخدم', 'مدرب', 'أستاذ', 'مدير'],
                datasets: [{
                    label: 'عدد المستخدمين',
                    data: [
                        <?= $stats['total_users'] - $stats['total_coaches'] - $stats['total_teachers'] - 1 ?>,
                        <?= $stats['total_coaches'] ?>,
                        <?= $stats['total_teachers'] ?>,
                        1
                    ],
                    backgroundColor: ['#64748b', '#4caf50', '#3b82f6', '#ef4444'],
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal' },
                            stepSize: 1
                        },
                        grid: { color: 'rgba(255,255,255,0.04)' }
                    },
                    x: {
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal' }
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    </script>

</body>
</html>