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
// إنشاء جدول المدرسين إذا لم يكن موجوداً
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teachers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            subject VARCHAR(100),
            qualification VARCHAR(100),
            experience_years INT DEFAULT 0,
            bio TEXT,
            hourly_rate DECIMAL(10,2) DEFAULT 0,
            is_available BOOLEAN DEFAULT TRUE,
            rating DECIMAL(3,2) DEFAULT 0,
            total_students INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// التأكد من وجود جميع الأعمدة المطلوبة في جدول teachers
// ============================================================
try {
    // التحقق من وجود عمود is_available
    $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE 'is_available'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN is_available BOOLEAN DEFAULT TRUE");
    }
    
    // التحقق من وجود عمود rating
    $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE 'rating'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN rating DECIMAL(3,2) DEFAULT 0");
    }
    
    // التحقق من وجود عمود total_students
    $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE 'total_students'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN total_students INT DEFAULT 0");
    }
} catch (PDOException $e) {
    // تجاهل الأخطاء
}

// ============================================================
// معالجة الإجراءات
// ============================================================

// حذف مدرس
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$deleteId]);
        $_SESSION['success_message'] = 'تم حذف المدرس بنجاح';
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'حدث خطأ أثناء حذف المدرس';
    }
    header("Location: teachers.php");
    exit();
}

// تبديل حالة التوفر
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggleId = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE teachers SET is_available = NOT is_available WHERE id = ?");
        $stmt->execute([$toggleId]);
        $_SESSION['success_message'] = 'تم تحديث حالة المدرس بنجاح';
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'حدث خطأ أثناء تحديث الحالة';
    }
    header("Location: teachers.php");
    exit();
}

// ============================================================
// جلب قائمة المدرسين مع بيانات المستخدمين
// ============================================================
$teachers = [];
$searchTerm = '';

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $searchTerm = trim($_GET['search']);
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, u.full_name, u.email, u.phone, u.gender, u.is_active, u.created_at as user_created_at
            FROM teachers t
            JOIN users u ON t.user_id = u.id
            WHERE u.full_name LIKE ? 
            OR u.email LIKE ?
            OR t.subject LIKE ?
            OR t.qualification LIKE ?
            ORDER BY t.created_at DESC
        ");
        $searchPattern = '%' . $searchTerm . '%';
        $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $teachers = [];
    }
} else {
    try {
        $stmt = $pdo->query("
            SELECT t.*, u.full_name, u.email, u.phone, u.gender, u.is_active, u.created_at as user_created_at
            FROM teachers t
            JOIN users u ON t.user_id = u.id
            ORDER BY t.created_at DESC
        ");
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $teachers = [];
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getStatusBadge($isActive) {
    return $isActive 
        ? '<span class="badge bg-success">نشط</span>' 
        : '<span class="badge bg-danger">غير نشط</span>';
}

function getAvailabilityBadge($isAvailable) {
    // إذا كانت القيمة غير محددة، اعتبرها TRUE
    if (!isset($isAvailable)) {
        $isAvailable = true;
    }
    return $isAvailable 
        ? '<span class="badge bg-success">متاح</span>' 
        : '<span class="badge bg-warning">غير متاح</span>';
}

function getRatingStars($rating) {
    $rating = round($rating);
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= '<i class="fas fa-star" style="color:#f59e0b; font-size:0.8rem;"></i>';
        } else {
            $stars .= '<i class="far fa-star" style="color:#475569; font-size:0.8rem;"></i>';
        }
    }
    return $stars;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المدرسين | FitArabia</title>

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

        /* ===== CARDS ===== */
        .stat-card {
            background: #1a2332;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
        }

        .stat-card:hover {
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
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

        .table .user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table .user-cell .avatar-sm {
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

        .table .user-cell .user-name {
            font-weight: 600;
            color: #f1f5f9;
            font-size: 0.9rem;
        }

        .table .user-cell .user-email {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            font-size: 0.8rem;
            text-decoration: none;
        }

        .btn-action:hover {
            transform: scale(1.05);
        }

        .btn-action.toggle-available {
            background: rgba(76, 175, 80, 0.15);
            color: #4caf50;
        }

        .btn-action.toggle-available:hover {
            background: rgba(76, 175, 80, 0.25);
        }

        .btn-action.toggle-unavailable {
            background: rgba(255, 152, 0, 0.15);
            color: #ff9800;
        }

        .btn-action.toggle-unavailable:hover {
            background: rgba(255, 152, 0, 0.25);
        }

        .btn-action.edit {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        .btn-action.edit:hover {
            background: rgba(59, 130, 246, 0.25);
        }

        .btn-action.delete {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
        }

        .btn-action.delete:hover {
            background: rgba(239, 68, 68, 0.25);
        }

        .btn-add {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
            text-decoration: none;
            display: inline-block;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(45, 143, 71, 0.25);
            color: white;
        }

        .search-box {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 8px 16px;
            color: #f1f5f9;
            font-family: 'Tajawal', sans-serif;
            width: 250px;
        }

        .search-box:focus {
            outline: none;
            border-color: #2d8f47;
            background: rgba(255, 255, 255, 0.08);
        }

        .search-box::placeholder {
            color: #64748b;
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

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            display: block;
            color: #334155;
        }

        .badge {
            font-family: 'Tajawal', sans-serif;
            padding: 4px 12px;
            font-weight: 500;
            font-size: 0.7rem;
        }

        .teacher-stats {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        .teacher-stats span {
            display: inline-block;
            margin-left: 12px;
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
            .search-box { width: 100%; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 16px; }
            .table-container { padding: 12px; }
            .header { flex-wrap: wrap; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
            .table tbody td { font-size: 0.8rem; padding: 8px 4px; }
            .table .user-cell .user-name { font-size: 0.8rem; }
            .btn-action { width: 28px; height: 28px; font-size: 0.7rem; }
            .teacher-stats span { display: block; margin-left: 0; }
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
        <a href="teachers.php" class="nav-item active">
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
                    <h2>إدارة المدرسين</h2>
                    <p>إدارة جميع المدرسين ومتابعة أدائهم</p>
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

        <!-- ===== STATS SUMMARY ===== -->
        <?php if (count($teachers) > 0): ?>
            <div class="row g-2 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card" style="padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#94a3b8; font-size:0.85rem;">👥 الإجمالي</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= count($teachers) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card" style="padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#4caf50; font-size:0.85rem;">✅ متاح</span>
                            <span style="font-weight:700; color:#f1f5f9;">
                                <?php 
                                    $available = array_filter($teachers, function($t) {
                                        return isset($t['is_available']) ? $t['is_available'] == 1 : true;
                                    });
                                    echo count($available);
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card" style="padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#ff9800; font-size:0.85rem;">⏳ غير متاح</span>
                            <span style="font-weight:700; color:#f1f5f9;">
                                <?php 
                                    $unavailable = array_filter($teachers, function($t) {
                                        return isset($t['is_available']) ? $t['is_available'] == 0 : false;
                                    });
                                    echo count($unavailable);
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card" style="padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#f59e0b; font-size:0.85rem;">⭐ متوسط التقييم</span>
                            <span style="font-weight:700; color:#f1f5f9;">
                                <?php 
                                    $avgRating = 0;
                                    if (count($teachers) > 0) {
                                        $totalRating = array_sum(array_column($teachers, 'rating'));
                                        $avgRating = round($totalRating / count($teachers), 1);
                                    }
                                    echo $avgRating;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ===== SEARCH & ADD ===== -->
        <div class="row g-3 mb-4">
            <div class="col-md-8">
                <form method="GET" action="" class="d-flex gap-2">
                    <input type="text" name="search" class="search-box" 
                           placeholder="🔍 بحث عن مدرس..." 
                           value="<?= htmlspecialchars($searchTerm) ?>">
                    <button type="submit" class="btn-add" style="padding: 8px 20px; font-size:0.85rem;">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if (!empty($searchTerm)): ?>
                        <a href="teachers.php" class="btn-add" style="background: #475569; padding: 8px 20px; font-size:0.85rem; text-decoration:none;">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="teacher_add.php" class="btn-add">
                    <i class="fas fa-plus me-2"></i> إضافة مدرس
                </a>
            </div>
        </div>

        <!-- ===== TABLE ===== -->
        <div class="table-container">
            <?php if (count($teachers) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>المدرس</th>
                            <th>المادة</th>
                            <th>المؤهل</th>
                            <th>الخبرة</th>
                            <th>السعر/ساعة</th>
                            <th>التقييم</th>
                            <th>الحالة</th>
                            <th style="text-align: center;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <?php 
                                // تعيين القيم الافتراضية إذا كانت غير موجودة
                                $isAvailable = isset($teacher['is_available']) ? $teacher['is_available'] : true;
                            ?>
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <div class="avatar-sm">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <div class="user-name"><?= htmlspecialchars($teacher['full_name']) ?></div>
                                            <div class="user-email"><?= htmlspecialchars($teacher['email']) ?></div>
                                            <?php if (!empty($teacher['phone'])): ?>
                                                <div class="user-email" style="font-size:0.65rem;">
                                                    <i class="fas fa-phone"></i> <?= htmlspecialchars($teacher['phone']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size:0.9rem; color:#e2e8f0;">
                                        <?= htmlspecialchars($teacher['subject'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size:0.85rem; color:#94a3b8;">
                                        <?= htmlspecialchars($teacher['qualification'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size:0.9rem; color:#e2e8f0;">
                                        <?= $teacher['experience_years'] ?? 0 ?> سنة
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight:600; color:#4caf50;">
                                        <?= number_format($teacher['hourly_rate'] ?? 0, 2) ?> DA
                                    </span>
                                </td>
                                <td>
                                    <div><?= getRatingStars($teacher['rating'] ?? 0) ?></div>
                                    <span style="font-size:0.7rem; color:#94a3b8;">
                                        (<?= $teacher['total_students'] ?? 0 ?> طالب)
                                    </span>
                                </td>
                                <td>
                                    <?= getStatusBadge($teacher['is_active']) ?>
                                    <br>
                                    <?= getAvailabilityBadge($isAvailable) ?>
                                </td>
                                <td style="text-align: center;">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <!-- تبديل التوفر -->
                                        <a href="?toggle=<?= $teacher['id'] ?>" 
                                           class="btn-action <?= $isAvailable ? 'toggle-available' : 'toggle-unavailable' ?>"
                                           title="<?= $isAvailable ? 'تعطيل التوفر' : 'تفعيل التوفر' ?>">
                                            <i class="fas <?= $isAvailable ? 'fa-check' : 'fa-clock' ?>"></i>
                                        </a>
                                        
                                        <!-- تعديل -->
                                        <a href="teacher_edit.php?id=<?= $teacher['id'] ?>" 
                                           class="btn-action edit" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <!-- حذف -->
                                        <a href="?delete=<?= $teacher['id'] ?>" 
                                           class="btn-action delete" 
                                           title="حذف"
                                           onclick="return confirm('هل أنت متأكد من حذف هذا المدرس؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <h5 style="color: #94a3b8; margin-bottom: 8px;">لا يوجد مدرسين</h5>
                    <p style="color: #64748b; font-size: 0.9rem;">
                        <?= !empty($searchTerm) ? 'لا توجد نتائج للبحث عن "' . htmlspecialchars($searchTerm) . '"' : 'لم يتم إضافة أي مدرس بعد' ?>
                    </p>
                    <?php if (!empty($searchTerm)): ?>
                        <a href="teachers.php" style="color: #4ade80; text-decoration: none;">
                            <i class="fas fa-arrow-right"></i> عرض جميع المدرسين
                        </a>
                    <?php else: ?>
                        <a href="teacher_add.php" class="btn-add" style="margin-top: 12px;">
                            <i class="fas fa-plus me-2"></i> إضافة مدرس
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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