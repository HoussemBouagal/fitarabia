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
// جلب الإحصائيات الشاملة
// ============================================================
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'inactive_users' => 0,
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
    'active_subscriptions' => 0,
    'premium_subscriptions' => 0,
    'elite_subscriptions' => 0,
    'total_revenue' => 0,
    'today_registrations' => 0,
    'week_registrations' => 0,
    'month_registrations' => 0,
    'today_revenue' => 0,
    'week_revenue' => 0,
    'month_revenue' => 0
];

try {
    // إجمالي المستخدمين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المستخدمين النشطين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stats['active_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // المستخدمين غير النشطين
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 0");
    $stats['inactive_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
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
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN plan = 'premium' AND is_active = 1 THEN 1 ELSE 0 END) as premium,
            SUM(CASE WHEN plan = 'elite' AND is_active = 1 THEN 1 ELSE 0 END) as elite,
            SUM(price) as total_revenue
        FROM subscriptions
    ");
    $subResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_subscriptions'] = $subResult['total'] ?? 0;
    $stats['active_subscriptions'] = $subResult['active'] ?? 0;
    $stats['premium_subscriptions'] = $subResult['premium'] ?? 0;
    $stats['elite_subscriptions'] = $subResult['elite'] ?? 0;
    $stats['total_revenue'] = $subResult['total_revenue'] ?? 0;
    
    // تسجيلات اليوم
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
    $stats['today_registrations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // تسجيلات الأسبوع
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE YEARWEEK(created_at) = YEARWEEK(CURDATE())");
    $stats['week_registrations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // تسجيلات الشهر
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stats['month_registrations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // إيرادات اليوم
    $stmt = $pdo->query("SELECT SUM(price) as total FROM subscriptions WHERE DATE(created_at) = CURDATE()");
    $stats['today_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // إيرادات الأسبوع
    $stmt = $pdo->query("SELECT SUM(price) as total FROM subscriptions WHERE YEARWEEK(created_at) = YEARWEEK(CURDATE())");
    $stats['week_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // إيرادات الشهر
    $stmt = $pdo->query("SELECT SUM(price) as total FROM subscriptions WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stats['month_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
} catch (PDOException $e) {
    // في حالة عدم وجود جداول، استخدام بيانات افتراضية
}

// ============================================================
// جلب بيانات الرسم البياني للإشتراكات الشهرية
// ============================================================
$monthlyData = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count, SUM(price) as revenue 
            FROM subscriptions 
            WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
        ");
        $stmt->execute([$month]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $monthlyData[] = [
            'month' => $monthName,
            'count' => (int)($result['count'] ?? 0),
            'revenue' => (float)($result['revenue'] ?? 0)
        ];
    } catch (PDOException $e) {
        $monthlyData[] = ['month' => $monthName, 'count' => 0, 'revenue' => 0];
    }
}

// ============================================================
// جلب أكثر المستخدمين نشاطاً
// ============================================================
$topUsers = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.full_name, u.email, COUNT(a.id) as activity_count
        FROM users u
        LEFT JOIN activities a ON u.id = a.user_id
        GROUP BY u.id
        ORDER BY activity_count DESC
        LIMIT 5
    ");
    $topUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $topUsers = [];
}

// ============================================================
// جلب توزيع الأدوار
// ============================================================
$roleDistribution = [];
try {
    $stmt = $pdo->query("
        SELECT role, COUNT(*) as count 
        FROM users 
        GROUP BY role
    ");
    $roleDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $roleDistribution = [];
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatCurrency($amount) {
    return number_format($amount, 2) . ' DA';
}

function getPercentage($part, $total) {
    if ($total == 0) return 0;
    return round(($part / $total) * 100, 1);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات | FitArabia</title>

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

        /* ===== CARDS ===== */
        .stat-card {
            background: #1a2332;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        .stat-card .stat-icon.primary { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .stat-card .stat-icon.success { background: rgba(76, 175, 80, 0.15); color: #4caf50; }
        .stat-card .stat-icon.warning { background: rgba(255, 152, 0, 0.15); color: #ff9800; }
        .stat-card .stat-icon.danger { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .stat-card .stat-icon.info { background: rgba(0, 150, 136, 0.15); color: #009688; }
        .stat-card .stat-icon.purple { background: rgba(156, 39, 176, 0.15); color: #9c27b0; }

        .stat-card .stat-number {
            font-size: 1.8rem;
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

        /* ===== CHART CONTAINER ===== */
        .chart-container {
            position: relative;
            height: 250px;
        }

        /* ===== TABLE ===== */
        .table-container {
            background: #1a2332;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            overflow-x: auto;
        }

        .table {
            color: #e2e8f0;
            margin-bottom: 0;
        }

        .table thead th {
            color: #94a3b8;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 12px 8px;
        }

        .table tbody td {
            padding: 12px 8px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-cell .avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: #94a3b8;
            flex-shrink: 0;
        }

        .user-cell .user-name {
            font-weight: 600;
            color: #f1f5f9;
            font-size: 0.9rem;
        }

        .user-cell .user-email {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        .badge {
            font-family: 'Tajawal', sans-serif;
            padding: 4px 12px;
            font-weight: 500;
            font-size: 0.7rem;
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
            .header { flex-wrap: wrap; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .chart-container { height: 180px; }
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
        <a href="subscriptions.php" class="nav-item">
            <i class="fas fa-credit-card"></i> الإشتراكات
        </a>
        <a href="reports.php" class="nav-item active">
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
                    <h2>التقارير والإحصائيات</h2>
                    <p>نظرة شاملة على أداء المنصة والإحصائيات المختلفة</p>
                </div>
            </div>
            <div class="header-actions">
                <span class="admin-badge">👑 مدير</span>
                <a href="#" class="btn-icon" title="تصدير التقرير">
                    <i class="fas fa-download"></i>
                </a>
                <a href="#" class="btn-icon" title="طباعة">
                    <i class="fas fa-print"></i>
                </a>
            </div>
        </div>

        <!-- ===== STATS ROW 1 ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon primary"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?= $stats['total_users'] ?></div>
                    <div class="stat-label">إجمالي المستخدمين</div>
                    <span class="stat-change positive">● <?= $stats['active_users'] ?> نشط</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon success"><i class="fas fa-user-plus"></i></div>
                    <div class="stat-number"><?= $stats['today_registrations'] ?></div>
                    <div class="stat-label">تسجيلات اليوم</div>
                    <span class="stat-change positive">📈 +<?= $stats['week_registrations'] ?> هذا الأسبوع</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon warning"><i class="fas fa-credit-card"></i></div>
                    <div class="stat-number"><?= $stats['active_subscriptions'] ?></div>
                    <div class="stat-label">إشتراكات نشطة</div>
                    <span class="stat-change positive">💰 <?= formatCurrency($stats['total_revenue']) ?></span>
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

        <!-- ===== STATS ROW 2 ===== -->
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
            <div class="col-md-8">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-chart-line"></i> الإشتراكات والإيرادات الشهرية
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-chart-pie"></i> توزيع الأدوار
                    </div>
                    <div class="chart-container" style="height: 200px;">
                        <canvas id="roleChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== STATS ROW 3 ===== -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-clock"></i> الإحصائيات الزمنية
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div style="background:rgba(255,255,255,0.03);border-radius:10px;padding:12px;">
                                <div style="color:#94a3b8;font-size:0.75rem;">اليوم</div>
                                <div style="font-weight:700;font-size:1.3rem;color:#f1f5f9;">
                                    <?= $stats['today_registrations'] ?>
                                </div>
                                <div style="color:#4caf50;font-size:0.7rem;">
                                    +<?= formatCurrency($stats['today_revenue']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:rgba(255,255,255,0.03);border-radius:10px;padding:12px;">
                                <div style="color:#94a3b8;font-size:0.75rem;">هذا الأسبوع</div>
                                <div style="font-weight:700;font-size:1.3rem;color:#f1f5f9;">
                                    <?= $stats['week_registrations'] ?>
                                </div>
                                <div style="color:#3b82f6;font-size:0.7rem;">
                                    +<?= formatCurrency($stats['week_revenue']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:rgba(255,255,255,0.03);border-radius:10px;padding:12px;">
                                <div style="color:#94a3b8;font-size:0.75rem;">هذا الشهر</div>
                                <div style="font-weight:700;font-size:1.3rem;color:#f1f5f9;">
                                    <?= $stats['month_registrations'] ?>
                                </div>
                                <div style="color:#f59e0b;font-size:0.7rem;">
                                    +<?= formatCurrency($stats['month_revenue']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:rgba(255,255,255,0.03);border-radius:10px;padding:12px;">
                                <div style="color:#94a3b8;font-size:0.75rem;">الإجمالي</div>
                                <div style="font-weight:700;font-size:1.3rem;color:#f1f5f9;">
                                    <?= $stats['total_users'] ?>
                                </div>
                                <div style="color:#8b5cf6;font-size:0.7rem;">
                                    <?= formatCurrency($stats['total_revenue']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="section-title">
                        <i class="fas fa-star"></i> أكثر المستخدمين نشاطاً
                    </div>
                    <?php if (count($topUsers) > 0): ?>
                        <?php foreach ($topUsers as $index => $user): ?>
                            <div class="user-cell" style="padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.03);">
                                <div style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,0.05);display:flex;align-items:center;justify-content:center;font-size:0.8rem;color:#94a3b8;flex-shrink:0;">
                                    <?= $index + 1 ?>
                                </div>
                                <div style="flex:1;">
                                    <div style="font-weight:600;color:#f1f5f9;font-size:0.9rem;">
                                        <?= htmlspecialchars($user['full_name']) ?>
                                    </div>
                                    <div style="font-size:0.7rem;color:#94a3b8;">
                                        <?= htmlspecialchars($user['email']) ?>
                                    </div>
                                </div>
                                <div style="color:#4caf50;font-weight:700;font-size:0.9rem;">
                                    <?= $user['activity_count'] ?> نشاط
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align:center;padding:20px;color:#64748b;">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            لا توجد بيانات كافية
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== SUBSCRIPTION DETAILS TABLE ===== -->
        <div class="row">
            <div class="col-12">
                <div class="table-container">
                    <div class="section-title">
                        <i class="fas fa-list"></i> تفاصيل الإشتراكات
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الخطة</th>
                                <th>العدد</th>
                                <th>النسبة</th>
                                <th>الإيرادات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><span class="badge bg-secondary">مجاني</span></td>
                                <td><?= $stats['total_subscriptions'] - $stats['premium_subscriptions'] - $stats['elite_subscriptions'] ?></td>
                                <td>
                                    <?php 
                                        $freeCount = $stats['total_subscriptions'] - $stats['premium_subscriptions'] - $stats['elite_subscriptions'];
                                        echo getPercentage($freeCount, $stats['total_subscriptions']) . '%';
                                    ?>
                                </td>
                                <td><?= formatCurrency(0) ?></td>
                            </tr>
                            <tr>
                                <td><span class="badge bg-primary">مميز</span></td>
                                <td><?= $stats['premium_subscriptions'] ?></td>
                                <td><?= getPercentage($stats['premium_subscriptions'], $stats['total_subscriptions']) ?>%</td>
                                <td><?= formatCurrency($stats['premium_subscriptions'] * 2999) ?></td>
                            </tr>
                            <tr>
                                <td><span class="badge bg-warning" style="color:#0f172a;">النخبة</span></td>
                                <td><?= $stats['elite_subscriptions'] ?></td>
                                <td><?= getPercentage($stats['elite_subscriptions'], $stats['total_subscriptions']) ?>%</td>
                                <td><?= formatCurrency($stats['elite_subscriptions'] * 4999) ?></td>
                            </tr>
                            <tr style="border-top:2px solid rgba(255,255,255,0.1);">
                                <td><strong>الإجمالي</strong></td>
                                <td><strong><?= $stats['total_subscriptions'] ?></strong></td>
                                <td><strong>100%</strong></td>
                                <td><strong><?= formatCurrency($stats['total_revenue']) ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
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

        // ===== MONTHLY CHART =====
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyData = <?= json_encode($monthlyData) ?>;
        
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.map(d => d.month),
                datasets: [
                    {
                        label: 'عدد الإشتراكات',
                        data: monthlyData.map(d => d.count),
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: '#3b82f6',
                        borderWidth: 2,
                        borderRadius: 4,
                        yAxisID: 'y',
                        order: 1
                    },
                    {
                        label: 'الإيرادات (DA)',
                        data: monthlyData.map(d => d.revenue),
                        type: 'line',
                        borderColor: '#4caf50',
                        backgroundColor: 'rgba(76, 175, 80, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#4caf50',
                        pointRadius: 4,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1',
                        order: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 11 },
                            padding: 16,
                            usePointStyle: true,
                            pointStyle: 'circle',
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        position: 'right',
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 10 },
                            stepSize: 1
                        },
                        grid: { color: 'rgba(255,255,255,0.04)' }
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'left',
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 10 },
                            callback: function(value) {
                                return value.toLocaleString() + ' DA';
                            }
                        },
                        grid: { display: false }
                    },
                    x: {
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 10 }
                        },
                        grid: { display: false }
                    }
                }
            }
        });

        // ===== ROLE CHART (Pie) =====
        const roleCtx = document.getElementById('roleChart').getContext('2d');
        const roleData = <?= json_encode($roleDistribution) ?>;
        const roleLabels = roleData.map(r => {
            const labels = {
                'user': 'مستخدم',
                'coach': 'مدرب',
                'teacher': 'أستاذ',
                'admin': 'مدير'
            };
            return labels[r.role] || r.role;
        });
        const roleCounts = roleData.map(r => r.count);
        const roleColors = ['#64748b', '#4caf50', '#3b82f6', '#ef4444'];

        new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: roleLabels,
                datasets: [{
                    data: roleCounts,
                    backgroundColor: roleColors,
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
                            font: { family: 'Tajawal', size: 11 },
                            padding: 12,
                            usePointStyle: true,
                            pointStyle: 'circle',
                        }
                    }
                },
                cutout: '65%',
            }
        });
    </script>

</body>
</html>