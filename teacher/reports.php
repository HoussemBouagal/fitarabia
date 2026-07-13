<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'teacher') {
    header("Location: ../user/dashboard.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'أستاذ';

// ============================================================
// جلب بيانات الأستاذ
// ============================================================
$teacherId = null;
$teacher = null;

try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, school FROM teachers WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher) {
        $teacherId = $teacher['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO teachers (user_id, first_name, last_name, specialization, school)
            VALUES (:user_id, :first_name, :last_name, 'التربية البدنية', 'مدرسة ابتدائية')
        ");
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => ''
        ]);
        $teacherId = $pdo->lastInsertId();
    }
} catch (PDOException $e) {
    $teacherId = 1;
}

// ============================================================
// جلب البيانات للإحصائيات
// ============================================================

// === إحصائيات عامة ===
$stats = [
    'total_students' => 0,
    'total_classes' => 0,
    'total_tests' => 0,
    'total_competitions' => 0,
    'active_students' => 0,
    'injured_students' => 0,
    'avg_fitness' => 0,
    'avg_attendance' => 0,
    'primary_students' => 0,
    'middle_students' => 0,
    'secondary_students' => 0,
    'primary_classes' => 0,
    'middle_classes' => 0,
    'secondary_classes' => 0,
    'upcoming_tests' => 0,
    'completed_tests' => 0,
    'upcoming_competitions' => 0,
    'completed_competitions' => 0,
    'total_test_results' => 0,
    'avg_test_score' => 0
];

try {
    // إجمالي التلاميذ
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // التلاميذ النشطين والمصابين
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'injured' THEN 1 ELSE 0 END) as injured
        FROM students WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['active_students'] = $result['active'] ?? 0;
    $stats['injured_students'] = $result['injured'] ?? 0;
    
    // متوسط اللياقة والحضور
    $stmt = $pdo->prepare("
        SELECT AVG(fitness_level) as avg_fitness, AVG(attendance) as avg_attendance 
        FROM students WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['avg_fitness'] = round($result['avg_fitness'] ?? 0);
    $stats['avg_attendance'] = round($result['avg_attendance'] ?? 0);
    
    // عدد الفصول
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // توزيع التلاميذ حسب المرحلة
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN c.education_level = 'primary' THEN 1 ELSE 0 END) as primary_students,
            SUM(CASE WHEN c.education_level = 'middle' THEN 1 ELSE 0 END) as middle_students,
            SUM(CASE WHEN c.education_level = 'secondary' THEN 1 ELSE 0 END) as secondary_students
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['primary_students'] = $result['primary_students'] ?? 0;
    $stats['middle_students'] = $result['middle_students'] ?? 0;
    $stats['secondary_students'] = $result['secondary_students'] ?? 0;
    
    // توزيع الفصول حسب المرحلة
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN education_level = 'primary' THEN 1 ELSE 0 END) as primary_classes,
            SUM(CASE WHEN education_level = 'middle' THEN 1 ELSE 0 END) as middle_classes,
            SUM(CASE WHEN education_level = 'secondary' THEN 1 ELSE 0 END) as secondary_classes
        FROM classes 
        WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['primary_classes'] = $result['primary_classes'] ?? 0;
    $stats['middle_classes'] = $result['middle_classes'] ?? 0;
    $stats['secondary_classes'] = $result['secondary_classes'] ?? 0;
    
    // الاختبارات
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'upcoming' THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM tests WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_tests'] = $result['total'] ?? 0;
    $stats['upcoming_tests'] = $result['upcoming'] ?? 0;
    $stats['completed_tests'] = $result['completed'] ?? 0;
    
    // المنافسات
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'upcoming' THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM competitions WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_competitions'] = $result['total'] ?? 0;
    $stats['upcoming_competitions'] = $result['upcoming'] ?? 0;
    $stats['completed_competitions'] = $result['completed'] ?? 0;
    
    // نتائج الاختبارات
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            AVG(score) as avg_score
        FROM test_results tr
        JOIN tests t ON tr.test_id = t.id
        WHERE t.teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_test_results'] = $result['total'] ?? 0;
    $stats['avg_test_score'] = round($result['avg_score'] ?? 0);
    
} catch (PDOException $e) {
    // بيانات افتراضية
    $stats = [
        'total_students' => 45,
        'total_classes' => 3,
        'total_tests' => 5,
        'total_competitions' => 2,
        'active_students' => 40,
        'injured_students' => 5,
        'avg_fitness' => 72,
        'avg_attendance' => 85,
        'primary_students' => 0,
        'middle_students' => 15,
        'secondary_students' => 30,
        'primary_classes' => 0,
        'middle_classes' => 1,
        'secondary_classes' => 2,
        'upcoming_tests' => 2,
        'completed_tests' => 3,
        'upcoming_competitions' => 1,
        'completed_competitions' => 1,
        'total_test_results' => 45,
        'avg_test_score' => 78
    ];
}

// ============================================================
// جلب أفضل التلاميذ
// ============================================================
$topStudents = [];

try {
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as class_name 
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.teacher_id = :teacher_id AND s.status = 'active'
        ORDER BY s.fitness_level DESC
        LIMIT 10
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $topStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $topStudents = [];
}

// ============================================================
// جلب أداء الفصول
// ============================================================
$classPerformance = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.name,
            c.education_level,
            COUNT(s.id) as student_count,
            AVG(s.fitness_level) as avg_fitness,
            AVG(s.attendance) as avg_attendance,
            AVG(s.speed) as avg_speed,
            AVG(s.strength) as avg_strength,
            AVG(s.endurance) as avg_endurance,
            AVG(s.flexibility) as avg_flexibility
        FROM classes c
        LEFT JOIN students s ON s.class_id = c.id
        WHERE c.teacher_id = :teacher_id AND c.is_active = 1
        GROUP BY c.id
        ORDER BY avg_fitness DESC
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $classPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $classPerformance = [];
}

// ============================================================
// جلب نتائج الاختبارات الأخيرة
// ============================================================
$recentTestResults = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            t.title as test_title,
            t.date as test_date,
            c.name as class_name,
            COUNT(tr.id) as results_count,
            AVG(tr.score) as avg_score,
            MAX(tr.score) as max_score,
            MIN(tr.score) as min_score
        FROM tests t
        JOIN classes c ON t.class_id = c.id
        LEFT JOIN test_results tr ON tr.test_id = t.id
        WHERE t.teacher_id = :teacher_id AND t.status = 'completed'
        GROUP BY t.id
        ORDER BY t.date DESC
        LIMIT 5
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $recentTestResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentTestResults = [];
}

// ============================================================
// جلب توزيع مستويات اللياقة
// ============================================================
$fitnessDistribution = [
    'excellent' => 0, // 80-100
    'good' => 0,      // 60-79
    'average' => 0,   // 40-59
    'poor' => 0       // 0-39
];

try {
    $stmt = $pdo->prepare("
        SELECT fitness_level FROM students WHERE teacher_id = :teacher_id
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($students as $s) {
        $level = $s['fitness_level'] ?? 0;
        if ($level >= 80) $fitnessDistribution['excellent']++;
        elseif ($level >= 60) $fitnessDistribution['good']++;
        elseif ($level >= 40) $fitnessDistribution['average']++;
        else $fitnessDistribution['poor']++;
    }
} catch (PDOException $e) {
    $fitnessDistribution = ['excellent' => 5, 'good' => 20, 'average' => 15, 'poor' => 5];
}

// ============================================================
// جلب إحصائيات شهرية
// ============================================================
$monthlyStats = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(date, '%Y-%m') as month,
            COUNT(*) as tests_count,
            AVG(tr.score) as avg_score
        FROM tests t
        LEFT JOIN test_results tr ON tr.test_id = t.id
        WHERE t.teacher_id = :teacher_id AND t.status = 'completed'
        GROUP BY DATE_FORMAT(date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $monthlyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $monthlyStats = [];
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function getLevelLabel($level) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$level] ?? $level;
}

function getLevelBadge($level) {
    $badges = [
        'primary' => '<span class="badge bg-primary">ابتدائي</span>',
        'middle' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'secondary' => '<span class="badge bg-success">ثانوي</span>'
    ];
    return $badges[$level] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">نشط</span>',
        'injured' => '<span class="badge bg-danger">مصاب</span>',
        'inactive' => '<span class="badge bg-secondary">غير نشط</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getFitnessLevelLabel($level) {
    if ($level >= 80) return 'ممتاز 🏆';
    if ($level >= 60) return 'جيد ✅';
    if ($level >= 40) return 'متوسط 📊';
    return 'ضعيف 📉';
}

function getFitnessLevelColor($level) {
    if ($level >= 80) return '#4caf50';
    if ($level >= 60) return '#ff9800';
    if ($level >= 40) return '#f59e0b';
    return '#ef4444';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير | FitArabia</title>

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

        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
        }

        .header {
            background: #1e293b;
            padding: 14px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
            flex-wrap: wrap;
            gap: 8px;
        }

        .header .brand { display: flex; align-items: center; gap: 12px; }
        .header .brand .icon {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, #1a237e, #283593);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: white;
            box-shadow: 0 4px 15px rgba(26,35,126,0.3);
        }
        .header .brand h5 { font-weight: 800; font-size: 1.15rem; margin: 0; color: #f8fafc; }
        .header .brand small { color: #94a3b8; font-size: 0.7rem; display: block; margin-top: -2px; }
        .header .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .header .back-btn {
            color: #94a3b8; text-decoration: none; font-size: 0.85rem;
            padding: 6px 14px; border-radius: 12px;
            background: rgba(255,255,255,0.05);
            transition: 0.3s; border: 1px solid transparent;
        }
        .header .back-btn:hover { background: rgba(255,255,255,0.1); color: #f8fafc; border-color: rgba(255,255,255,0.1); }
        .role-badge {
            background: rgba(26,35,126,0.2);
            color: #90caf9;
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            font-weight: 600;
            border: 1px solid rgba(144,202,249,0.15);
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
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        .container-custom { max-width: 1200px; margin: 0 auto; padding: 20px 16px; }

        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
        .stat-card .stat-number { font-size: 1.8rem; font-weight: 900; color: #f1f5f9; }
        .stat-card .stat-label { color: #94a3b8; font-size: 0.8rem; }
        .stat-card .stat-icon { font-size: 1.5rem; margin-bottom: 6px; }

        .report-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .report-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .report-card .report-title {
            font-weight: 700;
            font-size: 1rem;
            color: #f1f5f9;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .report-card .report-title i { color: #4caf50; }

        .chart-container { position: relative; height: 200px; }

        .student-rank {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .student-rank:last-child { border-bottom: none; }

        .student-rank .rank {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.8rem;
            color: #94a3b8;
        }
        .student-rank .rank.gold { background: rgba(255,193,7,0.2); color: #ffd54f; }
        .student-rank .rank.silver { background: rgba(156,163,175,0.2); color: #9ca3af; }
        .student-rank .rank.bronze { background: rgba(205,127,50,0.2); color: #cd7f32; }

        .student-rank .student-info { flex: 1; }
        .student-rank .student-info .name { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .student-rank .student-info .class { font-size: 0.7rem; color: #94a3b8; }
        .student-rank .student-stats { font-size: 0.85rem; font-weight: 700; color: #4caf50; min-width: 50px; text-align: left; }

        .btn-export {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border: none;
            border-radius: 14px;
            padding: 10px 20px;
            color: white;
            font-weight: 700;
            transition: 0.25s;
            box-shadow: 0 4px 15px rgba(45,143,71,0.25);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Tajawal', sans-serif;
            cursor: pointer;
        }
        .btn-export:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(45,143,71,0.35); color: white; }

        .level-badge { font-size: 0.7rem; padding: 2px 10px; border-radius: 20px; }
        .level-badge.primary { background: rgba(59,130,246,0.2); color: #60a5fa; }
        .level-badge.middle { background: rgba(255,193,7,0.2); color: #ffd54f; }
        .level-badge.secondary { background: rgba(76,175,80,0.2); color: #81c784; }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .main-content { margin-right: 0; padding: 20px; }
            .hamburger { display: flex; }
        }

        @media (max-width: 768px) {
            .header { padding: 10px 14px; }
            .header .brand h5 { font-size: 1rem; }
            .container-custom { padding: 12px; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .chart-container { height: 180px; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .report-card { padding: 16px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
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
        <a href="students.php" class="nav-item">
            <i class="fas fa-user-graduate"></i> التلاميذ
        </a>
        <a href="classes.php" class="nav-item">
            <i class="fas fa-chalkboard"></i> الفصول
        </a>
        <a href="exams.php" class="nav-item">
            <i class="fas fa-clipboard-check"></i> الاختبارات
        </a>
        <a href="reports.php" class="nav-item active">
            <i class="fas fa-file-alt"></i> التقارير
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i> الملف الشخصي
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i> الإعدادات
        </a>

        <div class="user-profile">
            <div class="avatar">👤</div>
            <div class="info">
                <p class="name"><?= htmlspecialchars($teacher['first_name'] ?? $userName) ?></p>
                <p class="role">أستاذ</p>
            </div>
            <a href="../auth/logout.php" style="color: #7a8aa3; text-decoration: none;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <div class="main-content">

        <header class="header">
            <div class="brand">
                <div class="icon">📊</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>التقارير والإحصائيات</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
                <button class="btn-export" onclick="exportReport()">
                    <i class="fas fa-file-pdf"></i> تصدير التقرير
                </button>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-right"></i> <span>رجوع</span>
                </a>
            </div>
        </header>

        <div class="container-custom">

            <!-- ===== STATS ROW ===== -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $stats['total_students'] ?></div>
                        <div class="stat-label">إجمالي التلاميذ</div>
                        <span class="stat-change positive">✅ <?= $stats['active_students'] ?> نشط</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">💪</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $stats['avg_fitness'] ?>%</div>
                        <div class="stat-label">متوسط اللياقة</div>
                        <span class="stat-change <?= $stats['avg_fitness'] >= 70 ? 'positive' : 'negative' ?>">
                            <?= $stats['avg_fitness'] >= 70 ? 'جيد ✅' : 'يحتاج تحسين 📈' ?>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $stats['total_tests'] ?></div>
                        <div class="stat-label">الاختبارات</div>
                        <span class="stat-change positive">✅ <?= $stats['completed_tests'] ?> مكتمل</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number" style="color:#ffd54f;"><?= $stats['total_competitions'] ?></div>
                        <div class="stat-label">المنافسات</div>
                        <span class="stat-change positive">🏅 <?= $stats['completed_competitions'] ?> مكتمل</span>
                    </div>
                </div>
            </div>

            <!-- ===== EDUCATION LEVELS ===== -->
            <div class="row g-2 mb-4">
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(59,130,246,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#60a5fa;">🏫 ابتدائي</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $stats['primary_students'] ?> تلميذ</span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(255,193,7,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#ffd54f;">📚 متوسط</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $stats['middle_students'] ?> تلميذ</span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(76,175,80,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#81c784;">🎓 ثانوي</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $stats['secondary_students'] ?> تلميذ</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== CHARTS ===== -->
            <div class="row g-4 mb-4">
                <!-- توزيع مستويات اللياقة -->
                <div class="col-md-6">
                    <div class="report-card">
                        <div class="report-title">
                            <i class="fas fa-chart-pie"></i> توزيع مستويات اللياقة
                        </div>
                        <div class="chart-container">
                            <canvas id="fitnessChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- أداء الفصول -->
                <div class="col-md-6">
                    <div class="report-card">
                        <div class="report-title">
                            <i class="fas fa-chart-bar"></i> أداء الفصول
                        </div>
                        <div class="chart-container">
                            <canvas id="classChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== CLASS PERFORMANCE TABLE ===== -->
            <div class="report-card mb-4">
                <div class="report-title">
                    <i class="fas fa-table"></i> أداء الفصول بالتفصيل
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover" style="border-color: rgba(255,255,255,0.05);">
                        <thead>
                            <tr style="color: #94a3b8; border-bottom: 2px solid rgba(255,255,255,0.05);">
                                <th>الفصل</th>
                                <th>المرحلة</th>
                                <th>التلاميذ</th>
                                <th>اللياقة</th>
                                <th>الحضور</th>
                                <th>السرعة</th>
                                <th>القوة</th>
                                <th>التحمل</th>
                                <th>المرونة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($classPerformance)): ?>
                            <tr>
                                <td colspan="9" class="text-center" style="color:#94a3b8; padding:20px;">
                                    لا توجد بيانات كافية
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($classPerformance as $class): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                <td style="color:#f1f5f9; font-weight:500;"><?= htmlspecialchars($class['name']) ?></td>
                                <td><?= getLevelBadge($class['education_level'] ?? 'secondary') ?></td>
                                <td style="color:#f1f5f9;"><?= $class['student_count'] ?? 0 ?></td>
                                <td style="color:<?= getFitnessLevelColor($class['avg_fitness'] ?? 0) ?>; font-weight:600;">
                                    <?= round($class['avg_fitness'] ?? 0) ?>%
                                </td>
                                <td style="color:#60a5fa; font-weight:600;"><?= round($class['avg_attendance'] ?? 0) ?>%</td>
                                <td style="color:#f59e0b; font-weight:600;"><?= round($class['avg_speed'] ?? 0) ?>%</td>
                                <td style="color:#ef4444; font-weight:600;"><?= round($class['avg_strength'] ?? 0) ?>%</td>
                                <td style="color:#8b5cf6; font-weight:600;"><?= round($class['avg_endurance'] ?? 0) ?>%</td>
                                <td style="color:#06b6d4; font-weight:600;"><?= round($class['avg_flexibility'] ?? 0) ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===== TOP STUDENTS ===== -->
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="report-card">
                        <div class="report-title">
                            <i class="fas fa-crown" style="color:#ffd54f;"></i> أفضل التلاميذ
                        </div>
                        <?php if (empty($topStudents)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2rem;">👤</span>
                            <p style="color:#94a3b8;">لا يوجد تلاميذ مسجلين</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($topStudents as $index => $student): ?>
                        <div class="student-rank">
                            <div class="rank <?= $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : '')) ?>">
                                <?= $index + 1 ?>
                            </div>
                            <div class="student-info">
                                <div class="name">
                                    <?= htmlspecialchars($student['first_name'] ?? '') ?> <?= htmlspecialchars($student['last_name'] ?? '') ?>
                                    <?= getStatusBadge($student['status'] ?? 'active') ?>
                                </div>
                                <div class="class">
                                    <?= htmlspecialchars($student['class_name'] ?? 'غير مسجل') ?>
                                </div>
                            </div>
                            <div class="student-stats">
                                💪 <?= $student['fitness_level'] ?? 0 ?>%
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- نتائج الاختبارات الأخيرة -->
                <div class="col-md-6">
                    <div class="report-card">
                        <div class="report-title">
                            <i class="fas fa-clipboard-check"></i> نتائج الاختبارات الأخيرة
                        </div>
                        <?php if (empty($recentTestResults)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2rem;">📋</span>
                            <p style="color:#94a3b8;">لا توجد نتائج اختبارات مسجلة</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($recentTestResults as $result): ?>
                        <div class="student-rank">
                            <div class="rank" style="background:rgba(45,143,71,0.15); color:#4caf50;">
                                📊
                            </div>
                            <div class="student-info">
                                <div class="name" style="font-size:0.85rem;">
                                    <?= htmlspecialchars($result['test_title'] ?? 'اختبار') ?>
                                    <span style="font-size:0.65rem;color:#94a3b8;">
                                        (<?= htmlspecialchars($result['class_name'] ?? '') ?>)
                                    </span>
                                </div>
                                <div class="class">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($result['test_date'] ?? '') ?>
                                    <span style="margin:0 6px;">•</span>
                                    👥 <?= $result['results_count'] ?? 0 ?> تلميذ
                                </div>
                            </div>
                            <div class="student-stats" style="font-size:0.75rem; min-width:70px;">
                                <div style="color:#4caf50;">المتوسط: <?= round($result['avg_score'] ?? 0) ?></div>
                                <div style="color:#60a5fa; font-size:0.6rem;">الحد الأقصى: <?= $result['max_score'] ?? 0 ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ===== MONTHLY STATS ===== -->
            <?php if (!empty($monthlyStats)): ?>
            <div class="report-card mt-4">
                <div class="report-title">
                    <i class="fas fa-calendar-alt"></i> الإحصائيات الشهرية
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover" style="border-color: rgba(255,255,255,0.05);">
                        <thead>
                            <tr style="color: #94a3b8; border-bottom: 2px solid rgba(255,255,255,0.05);">
                                <th>الشهر</th>
                                <th>عدد الاختبارات</th>
                                <th>متوسط النتائج</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthlyStats as $stat): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                <td style="color:#f1f5f9;"><?= date('M Y', strtotime($stat['month'] . '-01')) ?></td>
                                <td style="color:#f1f5f9;"><?= $stat['tests_count'] ?? 0 ?></td>
                                <td style="color:#4caf50; font-weight:600;"><?= round($stat['avg_score'] ?? 0) ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- ===== SUMMARY ===== -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-file-alt"></i> ملخص التقارير
                </div>
                <div class="row g-2">
                    <div class="col-md-3 col-6">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            👤 الأستاذ: <strong style="color:#f1f5f9;"><?= htmlspecialchars($teacher['first_name'] ?? $userName) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            🏫 المدرسة: <strong style="color:#f1f5f9;"><?= htmlspecialchars($teacher['school'] ?? 'غير محدد') ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            👥 تلاميذ: <strong style="color:#60a5fa;"><?= $stats['total_students'] ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📅 تاريخ التقرير: <strong style="color:#f1f5f9;"><?= date('d M Y') ?></strong>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <script>
        // ============================================================
        // SIDEBAR TOGGLE
        // ============================================================
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
            }
        });

        // ============================================================
        // EXPORT REPORT
        // ============================================================
        function exportReport() {
            alert('📄 سيتم إنشاء تقرير PDF قريباً');
            // يمكن إضافة وظيفة تصدير PDF هنا
        }

        // ============================================================
        // CHARTS
        // ============================================================
        // Fitness Distribution Chart
        const fitnessCtx = document.getElementById('fitnessChart').getContext('2d');
        new Chart(fitnessCtx, {
            type: 'doughnut',
            data: {
                labels: ['ممتاز (80-100%)', 'جيد (60-79%)', 'متوسط (40-59%)', 'ضعيف (0-39%)'],
                datasets: [{
                    data: [
                        <?= $fitnessDistribution['excellent'] ?>,
                        <?= $fitnessDistribution['good'] ?>,
                        <?= $fitnessDistribution['average'] ?>,
                        <?= $fitnessDistribution['poor'] ?>
                    ],
                    backgroundColor: [
                        '#4caf50',
                        '#ff9800',
                        '#f59e0b',
                        '#ef4444'
                    ],
                    borderWidth: 2,
                    borderColor: '#0f172a'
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
                            font: { family: 'Tajawal', size: 10 },
                            padding: 8
                        }
                    }
                },
                cutout: '60%'
            }
        });

        // Class Performance Chart
        const classCtx = document.getElementById('classChart').getContext('2d');
        const classData = <?= json_encode(array_map(function($c) {
            return [
                'name' => $c['name'],
                'fitness' => round($c['avg_fitness'] ?? 0),
                'attendance' => round($c['avg_attendance'] ?? 0),
                'speed' => round($c['avg_speed'] ?? 0),
                'strength' => round($c['avg_strength'] ?? 0)
            ];
        }, $classPerformance)) ?>;

        const labels = classData.map(c => c.name);
        const fitnessData = classData.map(c => c.fitness);
        const attendanceData = classData.map(c => c.attendance);
        const speedData = classData.map(c => c.speed);
        const strengthData = classData.map(c => c.strength);

        new Chart(classCtx, {
            type: 'bar',
            data: {
                labels: labels.length > 0 ? labels : ['لا توجد بيانات'],
                datasets: [
                    {
                        label: 'اللياقة',
                        data: fitnessData.length > 0 ? fitnessData : [0],
                        backgroundColor: 'rgba(76, 175, 80, 0.7)',
                        borderColor: '#4caf50',
                        borderWidth: 2,
                        borderRadius: 4
                    },
                    {
                        label: 'الحضور',
                        data: attendanceData.length > 0 ? attendanceData : [0],
                        backgroundColor: 'rgba(59, 130, 246, 0.7)',
                        borderColor: '#3b82f6',
                        borderWidth: 2,
                        borderRadius: 4
                    },
                    {
                        label: 'السرعة',
                        data: speedData.length > 0 ? speedData : [0],
                        backgroundColor: 'rgba(255, 152, 0, 0.7)',
                        borderColor: '#ff9800',
                        borderWidth: 2,
                        borderRadius: 4
                    },
                    {
                        label: 'القوة',
                        data: strengthData.length > 0 ? strengthData : [0],
                        backgroundColor: 'rgba(239, 68, 68, 0.7)',
                        borderColor: '#ef4444',
                        borderWidth: 2,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#94a3b8',
                            font: { family: 'Tajawal', size: 10 },
                            padding: 8
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            color: '#64748b',
                            stepSize: 20
                        },
                        grid: {
                            color: 'rgba(255,255,255,0.03)'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#94a3b8'
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        console.log('📊 FitArabia - Reports');
        console.log('📊 Stats:', <?= json_encode($stats) ?>);
        console.log('👥 Top students:', <?= count($topStudents) ?>);
        console.log('📚 Classes:', <?= count($classPerformance) ?>);
        console.log('📋 Tests:', <?= $stats['total_tests'] ?>);
        console.log('🏆 Competitions:', <?= $stats['total_competitions'] ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>