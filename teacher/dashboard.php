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
// إنشاء الجداول إذا لم تكن موجودة
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teachers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            specialization VARCHAR(100),
            school VARCHAR(150),
            school_type ENUM('primary', 'middle', 'secondary') DEFAULT 'secondary',
            city VARCHAR(50),
            wilaya VARCHAR(50),
            experience_years INT DEFAULT 0,
            phone VARCHAR(20),
            bio TEXT,
            profile_image VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS classes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            grade VARCHAR(50),
            section VARCHAR(50),
            education_level ENUM('primary', 'middle', 'secondary') DEFAULT 'secondary',
            students_count INT DEFAULT 0,
            schedule VARCHAR(200),
            room VARCHAR(50),
            school_year VARCHAR(20),
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            INDEX idx_teacher_id (teacher_id),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            class_id INT,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            birth_date DATE,
            gender ENUM('male', 'female') DEFAULT 'male',
            phone VARCHAR(20),
            email VARCHAR(100),
            address TEXT,
            height DECIMAL(5,2),
            weight DECIMAL(5,2),
            fitness_level INT DEFAULT 0,
            speed INT DEFAULT 0,
            strength INT DEFAULT 0,
            endurance INT DEFAULT 0,
            flexibility INT DEFAULT 0,
            attendance INT DEFAULT 0,
            status ENUM('active', 'injured', 'inactive') DEFAULT 'active',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
            INDEX idx_teacher_id (teacher_id),
            INDEX idx_class_id (class_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tests (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            type ENUM('fitness', 'running', 'flexibility', 'strength', 'speed', 'endurance') DEFAULT 'fitness',
            date DATE NOT NULL,
            location VARCHAR(150),
            status ENUM('upcoming', 'completed', 'cancelled') DEFAULT 'upcoming',
            max_score INT DEFAULT 100,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            INDEX idx_teacher_id (teacher_id),
            INDEX idx_class_id (class_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS competitions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            type ENUM('athletics', 'football', 'swimming', 'basketball', 'other') DEFAULT 'other',
            education_level ENUM('primary', 'middle', 'secondary') DEFAULT 'secondary',
            date DATE NOT NULL,
            location VARCHAR(150) NOT NULL,
            participants INT DEFAULT 0,
            status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
            description TEXT,
            results TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            INDEX idx_teacher_id (teacher_id),
            INDEX idx_status (status),
            INDEX idx_education_level (education_level)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS test_results (
            id INT PRIMARY KEY AUTO_INCREMENT,
            test_id INT NOT NULL,
            student_id INT NOT NULL,
            score INT DEFAULT 0,
            grade VARCHAR(5),
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            UNIQUE KEY unique_result (test_id, student_id),
            INDEX idx_test_id (test_id),
            INDEX idx_student_id (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activities (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            action VARCHAR(255) NOT NULL,
            type ENUM('student', 'test', 'class', 'competition', 'injury', 'achievement') DEFAULT 'student',
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_type (type),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
} catch (PDOException $e) {}

// ============================================================
// جلب أو إنشاء بيانات الأستاذ
// ============================================================
$teacher = null;
$teacherId = null;

try {
    $stmt = $pdo->prepare("
        SELECT t.*, u.email, u.phone, u.full_name 
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE t.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        // إنشاء حساب أستاذ افتراضي للمستخدم الجديد
        $stmt = $pdo->prepare("
            INSERT INTO teachers (user_id, first_name, last_name, specialization, school, school_type, city, wilaya)
            VALUES (:user_id, :first_name, :last_name, 'التربية البدنية و الرياضية', 'مؤسسة تعليمية', 'secondary', '', '')
        ");
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => ''
        ]);
        $teacherId = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("
            SELECT t.*, u.email, u.phone, u.full_name 
            FROM teachers t
            JOIN users u ON t.user_id = u.id
            WHERE t.id = :id
        ");
        $stmt->execute(['id' => $teacherId]);
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $teacherId = $teacher['id'];
    }
} catch (PDOException $e) {
    $teacherId = 1;
    $teacher = [
        'id' => 1,
        'user_id' => $userId,
        'first_name' => $userName,
        'last_name' => '',
        'specialization' => 'التربية البدنية و الرياضية',
        'school' => 'مؤسسة تعليمية',
        'school_type' => 'secondary',
        'city' => '',
        'wilaya' => '',
        'experience_years' => 0
    ];
}

// ============================================================
// جلب الإحصائيات (بدون بيانات افتراضية)
// ============================================================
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
    'secondary_classes' => 0
];

try {
    // عدد الطلاب
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الطلاب النشطين
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :teacher_id AND status = 'active'");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['active_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // الطلاب المصابين
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :teacher_id AND status = 'injured'");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['injured_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // عدد الفصول
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_classes'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // عدد الاختبارات
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tests WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_tests'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // عدد المنافسات
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM competitions WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $stats['total_competitions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    // متوسط اللياقة والحضور
    $stmt = $pdo->prepare("SELECT AVG(fitness_level) as avg_fitness, AVG(attendance) as avg_attendance FROM students WHERE teacher_id = :teacher_id");
    $stmt->execute(['teacher_id' => $teacherId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['avg_fitness'] = round($result['avg_fitness'] ?? 0);
    $stats['avg_attendance'] = round($result['avg_attendance'] ?? 0);
    
    // توزيع الطلاب حسب المرحلة التعليمية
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
    $levelResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['primary_students'] = $levelResult['primary_students'] ?? 0;
    $stats['middle_students'] = $levelResult['middle_students'] ?? 0;
    $stats['secondary_students'] = $levelResult['secondary_students'] ?? 0;
    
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
    $classResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['primary_classes'] = $classResult['primary_classes'] ?? 0;
    $stats['middle_classes'] = $classResult['middle_classes'] ?? 0;
    $stats['secondary_classes'] = $classResult['secondary_classes'] ?? 0;
    
} catch (PDOException $e) {
    // ✅ في حالة عدم وجود بيانات، تبقى الأصفار (بدون بيانات افتراضية)
}

// ============================================================
// جلب آخر النشاطات (بدون بيانات افتراضية)
// ============================================================
$recentActivities = [];

try {
    $stmt = $pdo->prepare("
        SELECT * FROM activities 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT 6
    ");
    $stmt->execute(['user_id' => $userId]);
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ✅ تبقى فارغة
}

// ============================================================
// جلب الفصول (بدون بيانات افتراضية)
// ============================================================
$classes = [];

try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count
        FROM classes c
        WHERE c.teacher_id = :teacher_id AND c.is_active = 1
        ORDER BY c.education_level, c.grade
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ✅ تبقى فارغة
}

// ============================================================
// جلب الاختبارات القادمة (بدون بيانات افتراضية)
// ============================================================
$upcomingTests = [];

try {
    $stmt = $pdo->prepare("
        SELECT t.*, c.name as class_name 
        FROM tests t
        JOIN classes c ON t.class_id = c.id
        WHERE t.teacher_id = :teacher_id AND t.status = 'upcoming'
        ORDER BY t.date ASC
        LIMIT 5
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $upcomingTests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ✅ تبقى فارغة
}

// ============================================================
// جلب المنافسات القادمة (بدون بيانات افتراضية)
// ============================================================
$upcomingCompetitions = [];

try {
    $stmt = $pdo->prepare("
        SELECT * FROM competitions 
        WHERE teacher_id = :teacher_id AND status = 'upcoming'
        ORDER BY date ASC
        LIMIT 3
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $upcomingCompetitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ✅ تبقى فارغة
}

// ============================================================
// جلب أفضل الطلاب (بدون بيانات افتراضية)
// ============================================================
$topStudents = [];

try {
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as class_name 
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.teacher_id = :teacher_id AND s.status = 'active'
        ORDER BY s.fitness_level DESC
        LIMIT 5
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $topStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ✅ تبقى فارغة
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

function getEducationLevelLabel($level) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$level] ?? $level;
}

function getEducationLevelBadge($level) {
    $badges = [
        'primary' => '<span class="badge bg-primary">ابتدائي</span>',
        'middle' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'secondary' => '<span class="badge bg-success">ثانوي</span>'
    ];
    return $badges[$level] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

$activityIcons = [
    'student' => 'fa-user-plus',
    'test' => 'fa-clipboard-check',
    'class' => 'fa-chalkboard',
    'competition' => 'fa-trophy',
    'injury' => 'fa-heartbeat',
    'achievement' => 'fa-star'
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الأستاذ | FitArabia</title>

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

        .welcome-card {
            background: linear-gradient(145deg, #1a237e, #0d1a2b);
            border-radius: 24px;
            padding: 32px 36px;
            color: white;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(59, 130, 246, 0.2);
            margin-bottom: 24px;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .welcome-card .greeting {
            color: #60a5fa;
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

        .welcome-card .school-badge {
            display: inline-block;
            background: rgba(59, 130, 246, 0.15);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: 20px;
            padding: 4px 16px;
            color: #60a5fa;
            font-size: 0.8rem;
        }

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

        .quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            text-decoration: none;
            color: #e2e8f0;
            transition: 0.3s;
            text-align: center;
            height: 100%;
        }

        .quick-action:hover {
            background: rgba(59, 130, 246, 0.05);
            border-color: rgba(59, 130, 246, 0.2);
            transform: translateY(-3px);
            color: #f1f5f9;
        }

        .quick-action .icon { font-size: 2rem; margin-bottom: 6px; }
        .quick-action .label { font-size: 0.75rem; font-weight: 600; }
        .quick-action .desc { font-size: 0.65rem; color: #64748b; }

        .class-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            margin-bottom: 8px;
            border: 1px solid transparent;
            transition: 0.2s;
            flex-wrap: wrap;
            gap: 8px;
        }

        .class-item:hover { border-color: rgba(255, 255, 255, 0.05); }

        .class-item .class-info { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .class-item .class-info .name { font-weight: 600; color: #f1f5f9; }
        .class-item .class-info .detail { font-size: 0.75rem; color: #94a3b8; }
        .class-item .class-count { font-size: 0.85rem; color: #81c784; }

        .test-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
            margin-bottom: 6px;
            border: 1px solid transparent;
            transition: 0.2s;
            flex-wrap: wrap;
            gap: 6px;
        }

        .test-item:hover { border-color: rgba(255, 255, 255, 0.05); }
        .test-item .test-title { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .test-item .test-detail { font-size: 0.7rem; color: #94a3b8; }

        .competition-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
            margin-bottom: 6px;
            border: 1px solid transparent;
            transition: 0.2s;
            flex-wrap: wrap;
            gap: 6px;
        }

        .competition-item:hover { border-color: rgba(255, 255, 255, 0.05); }
        .competition-item .comp-title { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .competition-item .comp-detail { font-size: 0.7rem; color: #94a3b8; }

        .student-rank {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }

        .student-rank:last-child { border-bottom: none; }

        .student-rank .rank {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.8rem;
            color: #94a3b8;
        }

        .student-rank .rank.gold { background: rgba(255, 193, 7, 0.2); color: #ffd54f; }
        .student-rank .rank.silver { background: rgba(156, 163, 175, 0.2); color: #9ca3af; }
        .student-rank .rank.bronze { background: rgba(205, 127, 50, 0.2); color: #cd7f32; }

        .student-rank .student-info { flex: 1; }
        .student-rank .student-info .name { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .student-rank .student-info .class { font-size: 0.7rem; color: #94a3b8; }
        .student-rank .student-stats { font-size: 0.85rem; font-weight: 700; color: #4caf50; min-width: 50px; text-align: left; }

        .chart-container { position: relative; height: 200px; }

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
            .class-item { flex-direction: column; align-items: stretch; }
            .test-item { flex-direction: column; align-items: stretch; }
            .competition-item { flex-direction: column; align-items: stretch; }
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

        <a href="dashboard.php" class="nav-item active">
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
        <a href="reports.php" class="nav-item">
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

        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>لوحة الأستاذ</h2>
                    <p>مرحباً بك في فضاء التربية البدنية و الرياضية</p>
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

        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="greeting">🏫 مرحباً، <?= htmlspecialchars($teacher['first_name'] ?? $userName) ?></div>
                    <h2>مرحباً بك في فضاء التربية البدنية و الرياضية</h2>
                    <p>تابع تقدم تلاميذك وأداءهم من خلال لوحة التحكم الشاملة</p>
                    <span class="school-badge">
                        <i class="fas fa-school"></i> <?= htmlspecialchars($teacher['school'] ?? 'مؤسسة تعليمية') ?>
                        <?php if ($teacher['city']): ?>
                        • <?= htmlspecialchars($teacher['city']) ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="col-md-4 text-md-end">
                    <span style="color: #60a5fa; font-size: 0.9rem;">
                        <?= date('l, d F Y') ?>
                    </span>
                    <?php if ($teacher['experience_years'] > 0): ?>
                    <div style="color: #94a3b8; font-size: 0.8rem; margin-top: 4px;">
                        🏅 <?= $teacher['experience_years'] ?> سنة خبرة
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
                    <div class="stat-number"><?= $stats['total_students'] ?></div>
                    <div class="stat-label">إجمالي التلاميذ</div>
                    <?php if ($stats['active_students'] > 0): ?>
                    <span class="stat-change positive">● <?= $stats['active_students'] ?> نشط</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-chalkboard"></i></div>
                    <div class="stat-number"><?= $stats['total_classes'] ?></div>
                    <div class="stat-label">الفصول</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-clipboard-check"></i></div>
                    <div class="stat-number"><?= $stats['total_tests'] ?></div>
                    <div class="stat-label">الاختبارات</div>
                    <?php if (count($upcomingTests) > 0): ?>
                    <span class="stat-change">⏳ <?= count($upcomingTests) ?> قادمة</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-heartbeat"></i></div>
                    <div class="stat-number"><?= $stats['injured_students'] ?></div>
                    <div class="stat-label">تلاميذ مصابين</div>
                    <?php if ($stats['injured_students'] > 0): ?>
                    <span class="stat-change negative">⚠️ بحاجة لمتابعة</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($stats['total_students'] > 0 || $stats['total_classes'] > 0): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card" style="border-color: rgba(59,130,246,0.2);">
                    <div class="stat-icon blue"><i class="fas fa-school"></i></div>
                    <div class="stat-number" style="color:#60a5fa;"><?= $stats['primary_students'] ?></div>
                    <div class="stat-label">التلاميذ (ابتدائي)</div>
                    <?php if ($stats['primary_classes'] > 0): ?>
                    <span class="stat-change">📚 <?= $stats['primary_classes'] ?> فصول</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="border-color: rgba(255,193,7,0.2);">
                    <div class="stat-icon orange"><i class="fas fa-school"></i></div>
                    <div class="stat-number" style="color:#ffd54f;"><?= $stats['middle_students'] ?></div>
                    <div class="stat-label">التلاميذ (متوسط)</div>
                    <?php if ($stats['middle_classes'] > 0): ?>
                    <span class="stat-change">📚 <?= $stats['middle_classes'] ?> فصول</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="border-color: rgba(76,175,80,0.2);">
                    <div class="stat-icon green"><i class="fas fa-school"></i></div>
                    <div class="stat-number" style="color:#81c784;"><?= $stats['secondary_students'] ?></div>
                    <div class="stat-label">التلاميذ (ثانوي)</div>
                    <?php if ($stats['secondary_classes'] > 0): ?>
                    <span class="stat-change">📚 <?= $stats['secondary_classes'] ?> فصول</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="section-title">
            <i class="fas fa-bolt"></i> إجراءات سريعة
        </div>
        <div class="row g-2 mb-4">
            <div class="col-4 col-md-2">
                <a href="students.php" class="quick-action">
                    <span class="icon">👤</span>
                    <span class="label">التلاميذ</span>
                    <span class="desc">إدارة</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="classes.php" class="quick-action">
                    <span class="icon">🏫</span>
                    <span class="label">الفصول</span>
                    <span class="desc">إدارة</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="exams.php" class="quick-action">
                    <span class="icon">📝</span>
                    <span class="label">اختبارات</span>
                    <span class="desc">إنشاء</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="reports.php" class="quick-action">
                    <span class="icon">📊</span>
                    <span class="label">تقارير</span>
                    <span class="desc">عرض</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="profile.php" class="quick-action">
                    <span class="icon">⚙️</span>
                    <span class="label">الملف الشخصي</span>
                    <span class="desc">تعديل</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <div class="quick-action" onclick="alert('سيتم إنشاء تقرير جديد')">
                    <span class="icon">📋</span>
                    <span class="label">تقرير جديد</span>
                    <span class="desc">إنشاء</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-chalkboard"></i> الفصول
                        <span class="badge bg-primary rounded-pill ms-auto"><?= count($classes) ?></span>
                    </div>
                    <?php if (empty($classes)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">🏫</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا توجد فصول مسجلة</p>
                            <a href="classes.php" class="btn btn-outline-primary btn-sm mt-2">➕ إضافة فصل</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($classes as $class): ?>
                        <div class="class-item">
                            <div class="class-info">
                                <div>
                                    <div class="name">
                                        <?= htmlspecialchars($class['name']) ?>
                                        <?= getEducationLevelBadge($class['education_level'] ?? 'secondary') ?>
                                    </div>
                                    <div class="detail">
                                        <i class="fas fa-user"></i> <?= $class['student_count'] ?? 0 ?> تلميذ
                                        <?php if ($class['schedule']): ?>
                                        <span style="margin:0 6px;">•</span>
                                        <i class="fas fa-clock"></i> <?= htmlspecialchars($class['schedule']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="class-count">
                                <?php if ($class['is_active']): ?>
                                <span class="badge bg-success">نشط</span>
                                <?php else: ?>
                                <span class="badge bg-secondary">غير نشط</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <a href="classes.php" class="btn btn-outline-primary btn-sm w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> إدارة الفصول
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-clipboard-check"></i> الاختبارات القادمة
                        <span class="badge bg-warning rounded-pill ms-auto"><?= count($upcomingTests) ?></span>
                    </div>
                    <?php if (empty($upcomingTests)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">📋</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا توجد اختبارات قادمة</p>
                            <a href="exams.php" class="btn btn-outline-primary btn-sm mt-2">➕ إضافة اختبار</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingTests as $test): ?>
                        <div class="test-item">
                            <div>
                                <div class="test-title"><?= htmlspecialchars($test['title']) ?></div>
                                <div class="test-detail">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($test['date']) ?>
                                    <span style="margin:0 6px;">•</span>
                                    <i class="fas fa-chalkboard"></i> <?= htmlspecialchars($test['class_name'] ?? 'غير محدد') ?>
                                </div>
                            </div>
                            <span class="badge bg-primary">قادم</span>
                        </div>
                        <?php endforeach; ?>
                        <a href="exams.php" class="btn btn-outline-primary btn-sm w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> إدارة الاختبارات
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-2">
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-trophy"></i> المنافسات القادمة
                        <span class="badge bg-warning rounded-pill ms-auto"><?= count($upcomingCompetitions) ?></span>
                    </div>
                    <?php if (empty($upcomingCompetitions)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">🏆</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا توجد منافسات قادمة</p>
                            <a href="exams.php" class="btn btn-outline-primary btn-sm mt-2">➕ إضافة منافسة</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingCompetitions as $comp): ?>
                        <div class="competition-item">
                            <div>
                                <div class="comp-title"><?= htmlspecialchars($comp['title']) ?></div>
                                <div class="comp-detail">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($comp['date']) ?>
                                    <span style="margin:0 6px;">•</span>
                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($comp['location']) ?>
                                    <span style="margin:0 6px;">•</span>
                                    <?= getEducationLevelBadge($comp['education_level'] ?? 'secondary') ?>
                                </div>
                            </div>
                            <span class="badge bg-warning text-dark">قادم</span>
                        </div>
                        <?php endforeach; ?>
                        <a href="exams.php" class="btn btn-outline-primary btn-sm w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> إدارة المنافسات
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-crown"></i> أفضل التلاميذ
                        <span class="badge bg-warning rounded-pill ms-auto">🏅 لياقة</span>
                    </div>
                    <?php if (empty($topStudents)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">👤</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا يوجد تلاميذ مسجلين</p>
                            <a href="students.php" class="btn btn-outline-primary btn-sm mt-2">➕ إضافة تلميذ</a>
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
                                </div>
                                <div class="class">
                                    <?= htmlspecialchars($student['class_name'] ?? 'غير مسجل') ?>
                                    <?php if ($student['fitness_level'] > 0): ?>
                                    • مستوى اللياقة: <?= $student['fitness_level'] ?>%
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="student-stats">
                                💪 <?= $student['fitness_level'] ?? 0 ?>%
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <a href="students.php" class="btn btn-outline-primary btn-sm w-100 mt-2">
                            <i class="fas fa-users"></i> عرض جميع التلاميذ
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
            <div class="section-title" style="color:#60a5fa; margin-bottom:8px;">
                <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح للأستاذ
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        📝 خطط دروسك مسبقاً وفقاً للمرحلة التعليمية
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        📊 تابع تقدم كل تلميذ بشكل فردي
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        🏆 شجع التلاميذ على المشاركة في المنافسات
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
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

        console.log('🏫 FitArabia - Teacher Dashboard');
        console.log('👨‍🏫 Teacher:', <?= json_encode($teacher['first_name'] ?? $userName) ?>);
        console.log('📊 Students:', <?= $stats['total_students'] ?>);
        console.log('📚 Classes:', <?= $stats['total_classes'] ?>);
        console.log('📝 Tests:', <?= $stats['total_tests'] ?>);
        console.log('🏆 Competitions:', <?= $stats['total_competitions'] ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>