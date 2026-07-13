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
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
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
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// جلب أو إنشاء بيانات الأستاذ
// ============================================================
$teacherId = null;
$teacher = null;

try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM teachers WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher) {
        $teacherId = $teacher['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO teachers (user_id, first_name, last_name, specialization, school, school_type)
            VALUES (:user_id, :first_name, :last_name, 'التربية البدنية', 'مدرسة ابتدائية', 'primary')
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
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// === حذف فصل ===
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $classId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT name FROM classes WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->execute(['id' => $classId, 'teacher_id' => $teacherId]);
        $class = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($class) {
            // التحقق من وجود تلاميذ في الفصل
            $checkStmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE class_id = :class_id");
            $checkStmt->execute(['class_id' => $classId]);
            $count = $checkStmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
            
            if ($count > 0) {
                $message = '❌ لا يمكن حذف الفصل لأنه يحتوي على ' . $count . ' تلميذ';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("DELETE FROM classes WHERE id = :id AND teacher_id = :teacher_id");
                $stmt->execute(['id' => $classId, 'teacher_id' => $teacherId]);
                $message = '✅ تم حذف الفصل "' . htmlspecialchars($class['name']) . '" بنجاح';
                $messageType = 'success';
            }
        } else {
            $message = '❌ الفصل غير موجود';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف الفصل';
        $messageType = 'danger';
    }
}

// === إضافة فصل جديد ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_class'])) {
    $name = trim($_POST['name'] ?? '');
    $grade = trim($_POST['grade'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $educationLevel = $_POST['education_level'] ?? 'secondary';
    $schedule = trim($_POST['schedule'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $schoolYear = trim($_POST['school_year'] ?? date('Y') . '-' . (date('Y') + 1));
    $isActive = isset($_POST['is_active']) ? 1 : 1;
    
    if (empty($name)) {
        $message = '❌ الرجاء إدخال اسم الفصل';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO classes (
                    teacher_id, name, grade, section, education_level, 
                    schedule, room, school_year, is_active
                ) VALUES (
                    :teacher_id, :name, :grade, :section, :education_level,
                    :schedule, :room, :school_year, :is_active
                )
            ");
            $stmt->execute([
                'teacher_id' => $teacherId,
                'name' => $name,
                'grade' => $grade,
                'section' => $section,
                'education_level' => $educationLevel,
                'schedule' => $schedule,
                'room' => $room,
                'school_year' => $schoolYear,
                'is_active' => $isActive
            ]);
            $message = '✅ تم إضافة الفصل "' . htmlspecialchars($name) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة الفصل: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث فصل ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_class'])) {
    $classId = (int)$_POST['class_id'];
    $name = trim($_POST['name'] ?? '');
    $grade = trim($_POST['grade'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $educationLevel = $_POST['education_level'] ?? 'secondary';
    $schedule = trim($_POST['schedule'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $schoolYear = trim($_POST['school_year'] ?? date('Y') . '-' . (date('Y') + 1));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name)) {
        $message = '❌ الرجاء إدخال اسم الفصل';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE classes SET 
                    name = :name,
                    grade = :grade,
                    section = :section,
                    education_level = :education_level,
                    schedule = :schedule,
                    room = :room,
                    school_year = :school_year,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id AND teacher_id = :teacher_id
            ");
            $stmt->execute([
                'id' => $classId,
                'teacher_id' => $teacherId,
                'name' => $name,
                'grade' => $grade,
                'section' => $section,
                'education_level' => $educationLevel,
                'schedule' => $schedule,
                'room' => $room,
                'school_year' => $schoolYear,
                'is_active' => $isActive
            ]);
            $message = '✅ تم تحديث الفصل "' . htmlspecialchars($name) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث الفصل: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات الفصول
// ============================================================
$classes = [];
$totalClasses = 0;
$activeClasses = 0;
$primaryClasses = 0;
$middleClasses = 0;
$secondaryClasses = 0;
$totalStudents = 0;

try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM students WHERE class_id = c.id) as students_count
        FROM classes c
        WHERE c.teacher_id = :teacher_id
        ORDER BY 
            FIELD(c.education_level, 'primary', 'middle', 'secondary'),
            c.grade, c.name
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalClasses = count($classes);
    $activeClasses = count(array_filter($classes, fn($c) => $c['is_active'] == 1));
    $primaryClasses = count(array_filter($classes, fn($c) => $c['education_level'] === 'primary'));
    $middleClasses = count(array_filter($classes, fn($c) => $c['education_level'] === 'middle'));
    $secondaryClasses = count(array_filter($classes, fn($c) => $c['education_level'] === 'secondary'));
    $totalStudents = array_sum(array_column($classes, 'students_count'));
    
} catch (PDOException $e) {
    $classes = [];
    $totalClasses = 0;
    $activeClasses = 0;
    $primaryClasses = 0;
    $middleClasses = 0;
    $secondaryClasses = 0;
    $totalStudents = 0;
}

// ============================================================
// الحصول على فصل واحد للعرض (AJAX)
// ============================================================
if (isset($_GET['get_class']) && isset($_GET['id'])) {
    $classId = (int)$_GET['id'];
    $singleClass = null;
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   (SELECT COUNT(*) FROM students WHERE class_id = c.id) as students_count
            FROM classes c
            WHERE c.id = :id AND c.teacher_id = :teacher_id
        ");
        $stmt->execute(['id' => $classId, 'teacher_id' => $teacherId]);
        $singleClass = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singleClass = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleClass) {
            echo json_encode(['success' => true, 'class' => $singleClass]);
        } else {
            echo json_encode(['success' => false, 'message' => 'الفصل غير موجود']);
        }
        exit();
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function getLevelBadge($level) {
    $badges = [
        'primary' => '<span class="badge bg-primary">ابتدائي</span>',
        'middle' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'secondary' => '<span class="badge bg-success">ثانوي</span>'
    ];
    return $badges[$level] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getLevelIcon($level) {
    $icons = [
        'primary' => '🏫',
        'middle' => '📚',
        'secondary' => '🎓'
    ];
    return $icons[$level] ?? '🏫';
}

function getLevelLabel($level) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$level] ?? $level;
}

function getStatusBadge($isActive) {
    return $isActive 
        ? '<span class="badge bg-success">نشط</span>' 
        : '<span class="badge bg-secondary">غير نشط</span>';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الفصول | FitArabia</title>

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

        .class-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .class-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .class-card .class-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; flex-wrap: wrap; gap: 8px; }
        .class-card .class-name { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .class-card .class-meta { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0; }
        .class-card .class-meta .meta-item { font-size: 0.8rem; color: #94a3b8; background: rgba(255,255,255,0.03); padding: 2px 12px; border-radius: 12px; }
        .class-card .class-meta .meta-item strong { color: #f1f5f9; }
        .class-card .class-details { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin: 12px 0; padding: 12px 0; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .class-card .class-details .detail { font-size: 0.8rem; color: #94a3b8; }
        .class-card .class-details .detail strong { color: #f1f5f9; }
        .class-card .class-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 6px; }
        .class-card .class-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .class-card .class-footer .actions { display: flex; gap: 6px; }
        .class-card .class-footer .actions .btn-action {
            width: 32px; height: 32px;
            border-radius: 50%;
            border: none;
            background: rgba(255,255,255,0.05);
            color: #94a3b8;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .class-card .class-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .class-card .class-footer .actions .btn-action.danger:hover {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
        }

        .btn-add {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border: none;
            border-radius: 14px;
            padding: 12px 24px;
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
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(45,143,71,0.35); color: white; }

        .alert-custom {
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 16px;
            border: none;
        }
        .alert-custom-success { background: rgba(46,125,50,0.15); color: #81c784; border: 1px solid rgba(46,125,50,0.2); }
        .alert-custom-danger { background: rgba(239,68,68,0.15); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(6px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: #1e293b;
            border-radius: 24px;
            padding: 28px 24px;
            max-width: 550px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .modal-box .modal-handle { width: 40px; height: 4px; background: rgba(255,255,255,0.1); border-radius: 4px; margin: 0 auto 16px; }
        .modal-box .modal-title { font-size: 1.3rem; font-weight: 700; color: #f1f5f9; text-align: center; margin-bottom: 20px; }
        .modal-box .modal-title i { color: #4caf50; }
        .modal-box .form-label { color: #94a3b8; font-weight: 600; font-size: 0.85rem; margin-bottom: 4px; }
        .modal-box .form-control, .modal-box .form-select {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 10px 14px;
            color: #f1f5f9;
            font-size: 0.9rem;
            font-family: 'Tajawal', sans-serif;
        }
        .modal-box .form-control:focus, .modal-box .form-select:focus {
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45,143,71,0.1);
            background: rgba(255,255,255,0.08);
            color: #f1f5f9;
        }
        .modal-box .form-control::placeholder { color: #64748b; }
        .modal-box .form-select option { background: #1e293b; color: #f1f5f9; }
        .modal-box .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .modal-actions { display: flex; gap: 12px; margin-top: 20px; }
        .modal-actions .btn-save {
            flex: 1;
            background: #2d8f47;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            color: white;
            font-family: 'Tajawal', sans-serif;
        }
        .modal-actions .btn-save:hover { background: #1f7a3a; }
        .modal-actions .btn-cancel {
            flex: 1;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: #94a3b8;
            font-family: 'Tajawal', sans-serif;
        }
        .modal-actions .btn-cancel:hover { background: rgba(255,255,255,0.1); }

        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state .emoji { font-size: 4rem; display: block; }
        .empty-state h4 { color: #e2e8f0; margin-top: 12px; }
        .empty-state p { color: #94a3b8; font-size: 0.9rem; }

        .level-section-title {
            font-weight: 700;
            font-size: 1rem;
            color: #f1f5f9;
            margin: 16px 0 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: rgba(255,255,255,0.03);
            border-radius: 10px;
        }
        .level-section-title i { font-size: 1.3rem; }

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
            .class-card .class-details { grid-template-columns: 1fr; }
            .modal-box .form-row { grid-template-columns: 1fr; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .level-section-title { font-size: 0.9rem; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
            .class-card { padding: 16px; }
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
        <a href="classes.php" class="nav-item active">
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

        <header class="header">
            <div class="brand">
                <div class="icon">🏫</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>إدارة الفصول</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة فصل
                </button>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-right"></i> <span>رجوع</span>
                </a>
            </div>
        </header>

        <div class="container-custom">

            <?php if ($message): ?>
                <div class="alert-custom alert-custom-<?= $messageType ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">🏫</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalClasses ?></div>
                        <div class="stat-label">إجمالي الفصول</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $activeClasses ?></div>
                        <div class="stat-label">فصول نشطة</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $totalStudents ?></div>
                        <div class="stat-label">إجمالي التلاميذ</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-number" style="color:#8b5cf6;"><?= round($totalStudents / max($totalClasses, 1), 1) ?></div>
                        <div class="stat-label">متوسط التلاميذ/فصل</div>
                    </div>
                </div>
            </div>

            <!-- Education Levels Summary -->
            <div class="row g-2 mb-4">
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(59,130,246,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#60a5fa;">🏫 ابتدائي</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $primaryClasses ?> فصول</span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(255,193,7,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#ffd54f;">📚 متوسط</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $middleClasses ?> فصول</span>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-card" style="border-color: rgba(76,175,80,0.2); padding: 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="color:#81c784;">🎓 ثانوي</span>
                            <span style="font-weight:700; color:#f1f5f9;"><?= $secondaryClasses ?> فصول</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Classes Grid -->
            <?php if (empty($classes)): ?>
                <div class="empty-state">
                    <span class="emoji">🏫</span>
                    <h4>لا توجد فصول</h4>
                    <p>قم بإضافة فصل جديد لبدء إدارة فصولك</p>
                    <button class="btn btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة فصل جديد</button>
                </div>
            <?php else: ?>
                
                <!-- Primary Classes -->
                <?php 
                $primaryClassesList = array_filter($classes, fn($c) => $c['education_level'] === 'primary');
                if (!empty($primaryClassesList)):
                ?>
                <div class="level-section-title">
                    <i class="fas fa-school" style="color:#60a5fa;"></i>
                    المرحلة الابتدائية
                    <span class="badge bg-primary rounded-pill ms-auto"><?= count($primaryClassesList) ?> فصول</span>
                </div>
                <div class="row g-3 mb-3">
                    <?php foreach ($primaryClassesList as $class): ?>
                    <div class="col-md-6 col-lg-4">
                        <?php include 'class_card_template.php'; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Middle Classes -->
                <?php 
                $middleClassesList = array_filter($classes, fn($c) => $c['education_level'] === 'middle');
                if (!empty($middleClassesList)):
                ?>
                <div class="level-section-title">
                    <i class="fas fa-book-open" style="color:#ffd54f;"></i>
                    المرحلة المتوسطة
                    <span class="badge bg-warning rounded-pill ms-auto"><?= count($middleClassesList) ?> فصول</span>
                </div>
                <div class="row g-3 mb-3">
                    <?php foreach ($middleClassesList as $class): ?>
                    <div class="col-md-6 col-lg-4">
                        <?php include 'class_card_template.php'; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Secondary Classes -->
                <?php 
                $secondaryClassesList = array_filter($classes, fn($c) => $c['education_level'] === 'secondary');
                if (!empty($secondaryClassesList)):
                ?>
                <div class="level-section-title">
                    <i class="fas fa-graduation-cap" style="color:#81c784;"></i>
                    المرحلة الثانوية
                    <span class="badge bg-success rounded-pill ms-auto"><?= count($secondaryClassesList) ?> فصول</span>
                </div>
                <div class="row g-3">
                    <?php foreach ($secondaryClassesList as $class): ?>
                    <div class="col-md-6 col-lg-4">
                        <?php include 'class_card_template.php'; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($classes) ?> فصل
                </div>
            <?php endif; ?>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لإدارة الفصول
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📋 نظم الفصول حسب المرحلة التعليمية
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            👥 تابع عدد التلاميذ في كل فصل
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 خطط الحصص حسب جدول كل فصل
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة فصل ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-plus-circle"></i> إضافة فصل جديد</div>
            <form method="POST" action="">
                <input type="hidden" name="add_class" value="1">

                <div class="mb-3">
                    <label class="form-label">اسم الفصل <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="مثال: السنة الأولى ثانوي - شعبة آداب" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">المرحلة التعليمية <span class="text-danger">*</span></label>
                    <select name="education_level" class="form-select" required>
                        <option value="primary">🏫 ابتدائي</option>
                        <option value="middle">📚 متوسط</option>
                        <option value="secondary" selected>🎓 ثانوي</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المستوى الدراسي</label>
                        <input type="text" name="grade" class="form-control" placeholder="مثال: الأولى ثانوي">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الشعبة</label>
                        <input type="text" name="section" class="form-control" placeholder="مثال: آداب">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الجدول الزمني</label>
                        <input type="text" name="schedule" class="form-control" placeholder="مثال: الأحد، الثلاثاء 08:00-09:30">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">القاعة</label>
                        <input type="text" name="room" class="form-control" placeholder="مثال: القاعة رقم 3">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">السنة الدراسية</label>
                    <input type="text" name="school_year" class="form-control" value="<?= date('Y') . '-' . (date('Y') + 1) ?>">
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label" style="color:#94a3b8;">نشط</label>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: تعديل فصل ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل الفصل</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_class" value="1">
                <input type="hidden" name="class_id" id="edit_class_id">

                <div class="mb-3">
                    <label class="form-label">اسم الفصل <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">المرحلة التعليمية <span class="text-danger">*</span></label>
                    <select name="education_level" id="edit_education_level" class="form-select" required>
                        <option value="primary">🏫 ابتدائي</option>
                        <option value="middle">📚 متوسط</option>
                        <option value="secondary">🎓 ثانوي</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المستوى الدراسي</label>
                        <input type="text" name="grade" id="edit_grade" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الشعبة</label>
                        <input type="text" name="section" id="edit_section" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الجدول الزمني</label>
                        <input type="text" name="schedule" id="edit_schedule" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">القاعة</label>
                        <input type="text" name="room" id="edit_room" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">السنة الدراسية</label>
                    <input type="text" name="school_year" id="edit_school_year" class="form-control">
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                        <label class="form-check-label" style="color:#94a3b8;">نشط</label>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: عرض تفاصيل الفصل ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-info-circle"></i> تفاصيل الفصل</div>
            <div id="viewContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>
            <button class="btn btn-outline-secondary w-100 mt-3" onclick="closeViewModal()" style="border-radius:12px; padding:12px; font-family:'Tajawal', sans-serif;">
                إغلاق
            </button>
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
        // ADD MODAL
        // ============================================================
        function openAddModal() {
            document.getElementById('addModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // EDIT MODAL
        // ============================================================
        function openEditModal(classId) {
            fetch('classes.php?get_class=1&id=' + classId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const c = data.class;
                        document.getElementById('edit_class_id').value = c.id;
                        document.getElementById('edit_name').value = c.name || '';
                        document.getElementById('edit_education_level').value = c.education_level || 'secondary';
                        document.getElementById('edit_grade').value = c.grade || '';
                        document.getElementById('edit_section').value = c.section || '';
                        document.getElementById('edit_schedule').value = c.schedule || '';
                        document.getElementById('edit_room').value = c.room || '';
                        document.getElementById('edit_school_year').value = c.school_year || '';
                        document.getElementById('edit_is_active').checked = c.is_active == 1;
                        
                        document.getElementById('editModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات الفصل');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات الفصل');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewClass(classId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('classes.php?get_class=1&id=' + classId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const c = data.class;
                        const levelLabels = {
                            'primary': 'ابتدائي',
                            'middle': 'متوسط',
                            'secondary': 'ثانوي'
                        };
                        const status = c.is_active ? '✅ نشط' : '❌ غير نشط';
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:4rem; background:rgba(45,143,71,0.1); width:100px; height:100px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    🏫
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${c.name}</h4>
                                <div style="color:#81c784;">${levelLabels[c.education_level] || 'ثانوي'}</div>
                                <div style="margin-top:4px;">${status}</div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.9rem;">
                                ${c.grade ? `<div><span style="color:#94a3b8;">📋 المستوى:</span> <strong style="color:#f1f5f9;">${c.grade}</strong></div>` : ''}
                                ${c.section ? `<div><span style="color:#94a3b8;">📚 الشعبة:</span> <strong style="color:#f1f5f9;">${c.section}</strong></div>` : ''}
                                ${c.room ? `<div><span style="color:#94a3b8;">🏠 القاعة:</span> <strong style="color:#f1f5f9;">${c.room}</strong></div>` : ''}
                                ${c.schedule ? `<div><span style="color:#94a3b8;">📅 الجدول:</span> <strong style="color:#f1f5f9;">${c.schedule}</strong></div>` : ''}
                                ${c.school_year ? `<div><span style="color:#94a3b8;">📖 السنة الدراسية:</span> <strong style="color:#f1f5f9;">${c.school_year}</strong></div>` : ''}
                                <div><span style="color:#94a3b8;">👥 عدد التلاميذ:</span> <strong style="color:#f1f5f9;">${c.students_count || 0}</strong></div>
                                <div><span style="color:#94a3b8;">📅 تاريخ الإضافة:</span> <strong style="color:#f1f5f9;">${new Date(c.created_at).toLocaleDateString('ar-EG')}</strong></div>
                                <div><span style="color:#94a3b8;">🔄 آخر تحديث:</span> <strong style="color:#f1f5f9;">${new Date(c.updated_at).toLocaleDateString('ar-EG')}</strong></div>
                            </div>
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على الفصل</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('viewContent').innerHTML = `
                        <div class="text-center py-4">
                            <span style="font-size:3rem;">❌</span>
                            <p style="color:#ef4444;">حدث خطأ في جلب البيانات</p>
                        </div>
                    `;
                });
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // DELETE CLASS
        // ============================================================
        function deleteClass(classId, className) {
            if (confirm(`⚠️ هل أنت متأكد من حذف الفصل "${className}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + classId;
            }
        }

        // ============================================================
        // CLOSE MODALS ON OVERLAY CLICK
        // ============================================================
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('open');
                    document.body.style.overflow = '';
                }
            });
        });

        console.log('🏫 FitArabia - Classes Management');
        console.log('📊 Total classes:', <?= $totalClasses ?>);
        console.log('✅ Active:', <?= $activeClasses ?>);
        console.log('🏫 Primary:', <?= $primaryClasses ?>);
        console.log('📚 Middle:', <?= $middleClasses ?>);
        console.log('🎓 Secondary:', <?= $secondaryClasses ?>);
        console.log('👥 Total students:', <?= $totalStudents ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>