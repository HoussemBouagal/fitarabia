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
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// جلب أو إنشاء بيانات الأستاذ
// ============================================================
$teacherId = null;
$teacher = null;

try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, school, school_type FROM teachers WHERE user_id = :user_id");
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
// جلب الفصول للمعلم (فقط الفصول النشطة)
// ============================================================
$classes = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, name, education_level, grade, section 
        FROM classes 
        WHERE teacher_id = :teacher_id AND is_active = 1 
        ORDER BY education_level, grade
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $classes = [];
}

// ============================================================
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// === حذف تلميذ ===
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $studentId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT first_name, last_name FROM students WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->execute(['id' => $studentId, 'teacher_id' => $teacherId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id AND teacher_id = :teacher_id");
            $stmt->execute(['id' => $studentId, 'teacher_id' => $teacherId]);
            $message = '✅ تم حذف التلميذ "' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ التلميذ غير موجود';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف التلميذ';
        $messageType = 'danger';
    }
}

// === إضافة تلميذ جديد (مع التحقق من وجود فصل) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $gender = $_POST['gender'] ?? 'male';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $fitnessLevel = (int)($_POST['fitness_level'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');
    
    // ✅ التحقق من وجود فصول
    if (empty($classes)) {
        $message = '❌ لا يمكن إضافة تلميذ因为没有 فصول مسجلة. الرجاء إنشاء فصل أولاً.';
        $messageType = 'danger';
    } elseif (empty($firstName) || empty($lastName)) {
        $message = '❌ الرجاء إدخال الاسم الأول واسم العائلة';
        $messageType = 'danger';
    } elseif (empty($classId)) {
        $message = '❌ الرجاء اختيار الفصل';
        $messageType = 'danger';
    } else {
        try {
            // ✅ التحقق من أن الفصل يخص هذا المعلم وهو نشط
            $checkClass = $pdo->prepare("SELECT id FROM classes WHERE id = :id AND teacher_id = :teacher_id AND is_active = 1");
            $checkClass->execute(['id' => $classId, 'teacher_id' => $teacherId]);
            
            if ($checkClass->rowCount() == 0) {
                $message = '❌ الفصل غير موجود أو غير نشط';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO students (
                        teacher_id, class_id, first_name, last_name, birth_date, gender,
                        phone, email, height, weight, fitness_level, status, notes
                    ) VALUES (
                        :teacher_id, :class_id, :first_name, :last_name, :birth_date, :gender,
                        :phone, :email, :height, :weight, :fitness_level, :status, :notes
                    )
                ");
                $stmt->execute([
                    'teacher_id' => $teacherId,
                    'class_id' => $classId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'birth_date' => $birthDate,
                    'gender' => $gender,
                    'phone' => $phone,
                    'email' => $email,
                    'height' => $height,
                    'weight' => $weight,
                    'fitness_level' => $fitnessLevel,
                    'status' => $status,
                    'notes' => $notes
                ]);
                
                // ✅ تحديث عدد التلاميذ في الفصل
                $updateClass = $pdo->prepare("UPDATE classes SET students_count = students_count + 1 WHERE id = :id");
                $updateClass->execute(['id' => $classId]);
                
                $message = '✅ تم إضافة التلميذ "' . htmlspecialchars($firstName . ' ' . $lastName) . '" بنجاح';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة التلميذ: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث تلميذ ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {
    $studentId = (int)$_POST['student_id'];
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $gender = $_POST['gender'] ?? 'male';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $fitnessLevel = (int)($_POST['fitness_level'] ?? 0);
    $speed = (int)($_POST['speed'] ?? 0);
    $strength = (int)($_POST['strength'] ?? 0);
    $endurance = (int)($_POST['endurance'] ?? 0);
    $flexibility = (int)($_POST['flexibility'] ?? 0);
    $attendance = (int)($_POST['attendance'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');
    
    if (empty($firstName) || empty($lastName)) {
        $message = '❌ الرجاء إدخال الاسم الأول واسم العائلة';
        $messageType = 'danger';
    } else {
        try {
            // ✅ التحقق من الفصل
            if ($classId) {
                $checkClass = $pdo->prepare("SELECT id FROM classes WHERE id = :id AND teacher_id = :teacher_id AND is_active = 1");
                $checkClass->execute(['id' => $classId, 'teacher_id' => $teacherId]);
                if ($checkClass->rowCount() == 0) {
                    $message = '❌ الفصل غير موجود أو غير نشط';
                    $messageType = 'danger';
                    $classId = null;
                }
            }
            
            // جلب الفصل القديم لتحديث العداد
            $oldClass = $pdo->prepare("SELECT class_id FROM students WHERE id = :id");
            $oldClass->execute(['id' => $studentId]);
            $oldClassId = $oldClass->fetch(PDO::FETCH_ASSOC)['class_id'] ?? null;
            
            $stmt = $pdo->prepare("
                UPDATE students SET 
                    class_id = :class_id,
                    first_name = :first_name,
                    last_name = :last_name,
                    birth_date = :birth_date,
                    gender = :gender,
                    phone = :phone,
                    email = :email,
                    height = :height,
                    weight = :weight,
                    fitness_level = :fitness_level,
                    speed = :speed,
                    strength = :strength,
                    endurance = :endurance,
                    flexibility = :flexibility,
                    attendance = :attendance,
                    status = :status,
                    notes = :notes,
                    updated_at = NOW()
                WHERE id = :id AND teacher_id = :teacher_id
            ");
            $stmt->execute([
                'id' => $studentId,
                'teacher_id' => $teacherId,
                'class_id' => $classId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'phone' => $phone,
                'email' => $email,
                'height' => $height,
                'weight' => $weight,
                'fitness_level' => $fitnessLevel,
                'speed' => $speed,
                'strength' => $strength,
                'endurance' => $endurance,
                'flexibility' => $flexibility,
                'attendance' => $attendance,
                'status' => $status,
                'notes' => $notes
            ]);
            
            // ✅ تحديث عدد التلاميذ في الفصول
            if ($oldClassId && $oldClassId != $classId) {
                $updateOld = $pdo->prepare("UPDATE classes SET students_count = students_count - 1 WHERE id = :id");
                $updateOld->execute(['id' => $oldClassId]);
            }
            if ($classId && $oldClassId != $classId) {
                $updateNew = $pdo->prepare("UPDATE classes SET students_count = students_count + 1 WHERE id = :id");
                $updateNew->execute(['id' => $classId]);
            }
            
            $message = '✅ تم تحديث بيانات التلميذ "' . htmlspecialchars($firstName . ' ' . $lastName) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث التلميذ: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات التلاميذ
// ============================================================
$students = [];
$totalStudents = 0;
$activeStudents = 0;
$injuredStudents = 0;
$avgFitness = 0;
$avgAttendance = 0;

try {
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as class_name, c.education_level 
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.teacher_id = :teacher_id 
        ORDER BY s.fitness_level DESC, s.created_at DESC
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalStudents = count($students);
    $activeStudents = count(array_filter($students, fn($s) => $s['status'] === 'active'));
    $injuredStudents = count(array_filter($students, fn($s) => $s['status'] === 'injured'));
    $avgFitness = $totalStudents > 0 ? round(array_sum(array_column($students, 'fitness_level')) / $totalStudents) : 0;
    $avgAttendance = $totalStudents > 0 ? round(array_sum(array_column($students, 'attendance')) / $totalStudents) : 0;
    
} catch (PDOException $e) {
    $students = [];
    $totalStudents = 0;
    $activeStudents = 0;
    $injuredStudents = 0;
    $avgFitness = 0;
    $avgAttendance = 0;
}

// ============================================================
// معالجة الفلاتر
// ============================================================
$levelFilter = $_GET['level'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$searchFilter = $_GET['search'] ?? '';

$filteredStudents = array_filter($students, function($student) use ($levelFilter, $statusFilter, $searchFilter) {
    if ($levelFilter !== 'all' && ($student['education_level'] ?? '') !== $levelFilter) {
        return false;
    }
    if ($statusFilter !== 'all' && ($student['status'] ?? '') !== $statusFilter) {
        return false;
    }
    if (!empty($searchFilter)) {
        $search = strtolower($searchFilter);
        $name = strtolower(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
        if (strpos($name, $search) === false) {
            return false;
        }
    }
    return true;
});

// ============================================================
// الحصول على تلميذ واحد للعرض (AJAX)
// ============================================================
if (isset($_GET['get_student']) && isset($_GET['id'])) {
    $studentId = (int)$_GET['id'];
    $singleStudent = null;
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, c.name as class_name, c.education_level 
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE s.id = :id AND s.teacher_id = :teacher_id
        ");
        $stmt->execute(['id' => $studentId, 'teacher_id' => $teacherId]);
        $singleStudent = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singleStudent = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleStudent) {
            echo json_encode(['success' => true, 'student' => $singleStudent]);
        } else {
            echo json_encode(['success' => false, 'message' => 'التلميذ غير موجود']);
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

function calculateAge($birthDate) {
    if (!$birthDate) return null;
    try {
        $birth = new DateTime($birthDate);
        $now = new DateTime();
        $age = $now->diff($birth);
        return $age->y;
    } catch (Exception $e) {
        return null;
    }
}

function getStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">نشط</span>',
        'injured' => '<span class="badge bg-danger">مصاب</span>',
        'inactive' => '<span class="badge bg-secondary">غير نشط</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getLevelBadge($level) {
    $badges = [
        'primary' => '<span class="badge bg-primary">ابتدائي</span>',
        'middle' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'secondary' => '<span class="badge bg-success">ثانوي</span>'
    ];
    return $badges[$level] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getGenderIcon($gender) {
    return $gender === 'female' ? '👩' : '👨';
}

function getEducationLevelLabel($level) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$level] ?? $level;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التلاميذ | FitArabia</title>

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

        .filter-bar {
            background: #1e293b;
            border-radius: 16px;
            padding: 16px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        .filter-bar .filter-group { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-bar .filter-btn {
            padding: 6px 16px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            background: transparent;
            color: #94a3b8;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
        }
        .filter-bar .filter-btn:hover { background: rgba(255,255,255,0.05); }
        .filter-bar .filter-btn.active { background: #2d8f47; border-color: #2d8f47; color: #ffffff; }
        .filter-bar .filter-btn.active-danger { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .filter-bar .search-box { flex: 1; min-width: 180px; position: relative; }
        .filter-bar .search-box input {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 8px 16px 8px 40px;
            color: #f1f5f9;
            font-size: 0.9rem;
            font-family: 'Tajawal', sans-serif;
        }
        .filter-bar .search-box input::placeholder { color: #64748b; }
        .filter-bar .search-box input:focus { outline: none; border-color: #2d8f47; }
        .filter-bar .search-box .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .student-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .student-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .student-card .student-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .student-card .student-name { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .student-card .student-meta { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0; }
        .student-card .student-meta .meta { font-size: 0.75rem; color: #94a3b8; }
        .student-card .student-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin: 10px 0;
            padding: 10px 0;
            border-top: 1px solid rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .student-card .student-stats .stat { text-align: center; }
        .student-card .student-stats .stat .value { font-weight: 700; font-size: 1rem; color: #f1f5f9; }
        .student-card .student-stats .stat .label { font-size: 0.6rem; color: #94a3b8; }
        .student-card .student-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            flex-wrap: wrap;
            gap: 6px;
        }
        .student-card .student-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .student-card .student-footer .actions { display: flex; gap: 6px; }
        .student-card .student-footer .actions .btn-action {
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
        .student-card .student-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .student-card .student-footer .actions .btn-action.danger:hover {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
        }

        .fitness-bar { width: 100%; height: 4px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow: hidden; margin-top: 8px; }
        .fitness-bar .fitness-fill { height: 100%; border-radius: 4px; transition: width 0.6s ease; }
        .fitness-bar .fitness-fill.high { background: #4caf50; }
        .fitness-bar .fitness-fill.medium { background: #ff9800; }
        .fitness-bar .fitness-fill.low { background: #ef4444; }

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
            max-width: 600px;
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

        /* ✅ رسالة تحذير عند عدم وجود فصول */
        .no-classes-warning {
            background: rgba(255,193,7,0.08);
            border: 1px solid rgba(255,193,7,0.2);
            border-radius: 12px;
            padding: 12px 16px;
            color: #ffd54f;
            text-align: center;
            margin-bottom: 16px;
        }

        .no-classes-warning a {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 600;
        }

        .no-classes-warning a:hover {
            text-decoration: underline;
        }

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
            .filter-bar { flex-direction: column; align-items: stretch; }
            .filter-bar .filter-group { justify-content: center; }
            .filter-bar .search-box { min-width: 100%; }
            .student-card .student-stats { grid-template-columns: repeat(3, 1fr); }
            .student-card .student-footer { flex-direction: column; align-items: stretch; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .modal-box .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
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
        <a href="students.php" class="nav-item active">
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

        <header class="header">
            <div class="brand">
                <div class="icon">👥</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>إدارة التلاميذ</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
                <?php if (empty($classes)): ?>
                <button class="btn-add" disabled style="opacity:0.5; cursor:not-allowed;" title="لا يمكن الإضافة لأنه لا توجد فصول">
                    <i class="fas fa-plus-circle"></i> إضافة تلميذ
                </button>
                <?php else: ?>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة تلميذ
                </button>
                <?php endif; ?>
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

            <!-- ✅ تحذير عند عدم وجود فصول -->
            <?php if (empty($classes)): ?>
            <div class="no-classes-warning">
                <i class="fas fa-exclamation-triangle"></i>
                لا توجد فصول مسجلة. الرجاء <a href="classes.php">إنشاء فصل</a> أولاً قبل إضافة التلاميذ.
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalStudents ?></div>
                        <div class="stat-label">إجمالي التلاميذ</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $activeStudents ?></div>
                        <div class="stat-label">نشط</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">⚠️</div>
                        <div class="stat-number" style="color:#ef4444;"><?= $injuredStudents ?></div>
                        <div class="stat-label">مصاب</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">💪</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $avgFitness ?>%</div>
                        <div class="stat-label">متوسط اللياقة</div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="filter-bar">
                <div class="filter-group">
                    <a href="?level=all&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $levelFilter === 'all' ? 'active' : '' ?>">الكل</a>
                    <a href="?level=primary&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $levelFilter === 'primary' ? 'active' : '' ?>">🏫 ابتدائي</a>
                    <a href="?level=middle&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $levelFilter === 'middle' ? 'active' : '' ?>" style="color:#ffd54f;">📚 متوسط</a>
                    <a href="?level=secondary&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $levelFilter === 'secondary' ? 'active' : '' ?>" style="color:#81c784;">🎓 ثانوي</a>
                </div>
                
                <div class="filter-group">
                    <a href="?level=<?= $levelFilter ?>&status=all&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'all' ? 'active' : '' ?>">الكل</a>
                    <a href="?level=<?= $levelFilter ?>&status=active&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'active' ? 'active' : '' ?>" style="color:#4caf50;">نشط</a>
                    <a href="?level=<?= $levelFilter ?>&status=injured&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'injured' ? 'active-danger' : '' ?>" style="color:#ef4444;">مصاب</a>
                </div>

                <div class="search-box">
                    <span class="search-icon"><i class="fas fa-search"></i></span>
                    <form method="GET" action="">
                        <input type="hidden" name="level" value="<?= $levelFilter ?>">
                        <input type="hidden" name="status" value="<?= $statusFilter ?>">
                        <input type="text" name="search" placeholder="🔍 بحث عن تلميذ..." 
                               value="<?= htmlspecialchars($searchFilter) ?>"
                               onchange="this.form.submit()">
                    </form>
                </div>
            </div>

            <!-- Students -->
            <?php if (empty($filteredStudents)): ?>
                <div class="empty-state">
                    <span class="emoji">📭</span>
                    <h4>لا يوجد تلاميذ</h4>
                    <p>لم يتم العثور على تلاميذ مطابقين للبحث</p>
                    <?php if (!empty($classes)): ?>
                    <button class="btn btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة تلميذ جديد</button>
                    <?php else: ?>
                    <a href="classes.php" class="btn btn-outline-primary mt-3">🏫 إنشاء فصل أولاً</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($filteredStudents as $student): 
                        $age = calculateAge($student['birth_date'] ?? null);
                        $fitnessLevel = $student['fitness_level'] ?? 0;
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="student-card">
                            <div class="student-header">
                                <div>
                                    <div class="student-name">
                                        <?= getGenderIcon($student['gender'] ?? 'male') ?>
                                        <?= htmlspecialchars($student['first_name'] ?? '') ?> <?= htmlspecialchars($student['last_name'] ?? '') ?>
                                    </div>
                                    <div class="student-meta">
                                        <?= getLevelBadge($student['education_level'] ?? 'secondary') ?>
                                        <?= getStatusBadge($student['status'] ?? 'active') ?>
                                        <?php if ($student['class_name']): ?>
                                        <span class="meta">📚 <?= htmlspecialchars($student['class_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="font-size: 1.5rem;">👤</div>
                            </div>

                            <div class="student-stats">
                                <div class="stat">
                                    <div class="value" style="color:#4caf50;">💪 <?= $fitnessLevel ?>%</div>
                                    <div class="label">لياقة</div>
                                </div>
                                <div class="stat">
                                    <div class="value" style="color:#60a5fa;">📊 <?= $student['attendance'] ?? 0 ?>%</div>
                                    <div class="label">حضور</div>
                                </div>
                                <div class="stat">
                                    <div class="value" style="color:#f59e0b;">🎂 <?= $age ?? '?' ?></div>
                                    <div class="label">سنة</div>
                                </div>
                            </div>

                            <div class="fitness-bar">
                                <div class="fitness-fill <?= $fitnessLevel >= 75 ? 'high' : ($fitnessLevel >= 50 ? 'medium' : 'low') ?>" 
                                     style="width: <?= $fitnessLevel ?>%;"></div>
                            </div>

                            <div class="student-footer">
                                <div class="info">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($student['created_at'] ?? '') ?>
                                    <?php if ($student['height'] && $student['weight']): ?>
                                    <span style="margin:0 4px;">•</span>
                                    📏 <?= $student['height'] ?> سم / <?= $student['weight'] ?> كجم
                                    <?php endif; ?>
                                </div>
                                <div class="actions">
                                    <button class="btn-action" title="عرض التفاصيل" onclick="viewStudent(<?= $student['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action" title="تعديل" onclick="openEditModal(<?= $student['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action danger" title="حذف" onclick="deleteStudent(<?= $student['id'] ?>, '<?= htmlspecialchars($student['first_name'] ?? '') ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($filteredStudents) ?> تلميذ من أصل <?= $totalStudents ?>
                </div>
            <?php endif; ?>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لإدارة التلاميذ
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 تابع مستويات اللياقة لكل تلميذ بشكل دوري
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            🏅 شجع التلاميذ على تحسين أدائهم الرياضي
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📝 سجل ملاحظات عن تقدم كل تلميذ
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة تلميذ ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-user-plus"></i> إضافة تلميذ جديد</div>
            
            <?php if (empty($classes)): ?>
            <div class="alert alert-warning" style="background:rgba(255,193,7,0.1); border-color:rgba(255,193,7,0.2); color:#ffd54f; border-radius:12px;">
                <i class="fas fa-exclamation-triangle"></i> لا توجد فصول مسجلة. الرجاء <a href="classes.php" style="color:#60a5fa;">إنشاء فصل</a> أولاً.
            </div>
            <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="add_student" value="1">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control" placeholder="محمد" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" placeholder="بن صالح" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الفصل <span class="text-danger">*</span></label>
                        <select name="class_id" class="form-select" required>
                            <option value="">اختر الفصل</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?= $class['id'] ?>">
                                <?= htmlspecialchars($class['name']) ?> 
                                (<?= getEducationLevelLabel($class['education_level'] ?? 'secondary') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الجنس</label>
                        <select name="gender" class="form-select">
                            <option value="male">ذكر</option>
                            <option value="female">أنثى</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" class="form-select">
                            <option value="active">نشط</option>
                            <option value="injured">مصاب</option>
                            <option value="inactive">غير نشط</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-control" placeholder="0555123456">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" placeholder="student@example.com">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الطول (سم)</label>
                        <input type="number" name="height" class="form-control" step="0.1" placeholder="170">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوزن (كجم)</label>
                        <input type="number" name="weight" class="form-control" step="0.1" placeholder="65">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">مستوى اللياقة %</label>
                    <input type="number" name="fitness_level" class="form-control" value="50" min="0" max="100">
                </div>

                <div class="mb-3">
                    <label class="form-label">ملاحظات</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="أي ملاحظات إضافية..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddModal()">إلغاء</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== MODAL: تعديل تلميذ ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل بيانات التلميذ</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_student" value="1">
                <input type="hidden" name="student_id" id="edit_student_id">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الفصل <span class="text-danger">*</span></label>
                        <select name="class_id" id="edit_class_id" class="form-select" required>
                            <option value="">اختر الفصل</option>
                            <?php foreach ($classes as $class): ?>
                            <option value="<?= $class['id'] ?>">
                                <?= htmlspecialchars($class['name']) ?> 
                                (<?= getEducationLevelLabel($class['education_level'] ?? 'secondary') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الجنس</label>
                        <select name="gender" id="edit_gender" class="form-select">
                            <option value="male">ذكر</option>
                            <option value="female">أنثى</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" id="edit_birth_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">نشط</option>
                            <option value="injured">مصاب</option>
                            <option value="inactive">غير نشط</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الطول (سم)</label>
                        <input type="number" name="height" id="edit_height" class="form-control" step="0.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوزن (كجم)</label>
                        <input type="number" name="weight" id="edit_weight" class="form-control" step="0.1">
                    </div>
                </div>

                <hr style="border-color: rgba(255,255,255,0.05);">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">💪 اللياقة %</label>
                        <input type="number" name="fitness_level" id="edit_fitness" class="form-control" min="0" max="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">⚡ السرعة %</label>
                        <input type="number" name="speed" id="edit_speed" class="form-control" min="0" max="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">💪 القوة %</label>
                        <input type="number" name="strength" id="edit_strength" class="form-control" min="0" max="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">🏃 التحمل %</label>
                        <input type="number" name="endurance" id="edit_endurance" class="form-control" min="0" max="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">🧘 المرونة %</label>
                        <input type="number" name="flexibility" id="edit_flexibility" class="form-control" min="0" max="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">📊 الحضور %</label>
                        <input type="number" name="attendance" id="edit_attendance" class="form-control" min="0" max="100">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">ملاحظات</label>
                    <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: عرض تفاصيل التلميذ ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-user"></i> تفاصيل التلميذ</div>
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
            <?php if (empty($classes)): ?>
            alert('لا يمكن إضافة تلميذ لأنه لا توجد فصول. الرجاء إنشاء فصل أولاً.');
            window.location.href = 'classes.php';
            <?php else: ?>
            document.getElementById('addModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            <?php endif; ?>
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // EDIT MODAL
        // ============================================================
        function openEditModal(studentId) {
            fetch('students.php?get_student=1&id=' + studentId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const s = data.student;
                        document.getElementById('edit_student_id').value = s.id;
                        document.getElementById('edit_first_name').value = s.first_name || '';
                        document.getElementById('edit_last_name').value = s.last_name || '';
                        document.getElementById('edit_class_id').value = s.class_id || '';
                        document.getElementById('edit_gender').value = s.gender || 'male';
                        document.getElementById('edit_birth_date').value = s.birth_date || '';
                        document.getElementById('edit_status').value = s.status || 'active';
                        document.getElementById('edit_phone').value = s.phone || '';
                        document.getElementById('edit_email').value = s.email || '';
                        document.getElementById('edit_height').value = s.height || '';
                        document.getElementById('edit_weight').value = s.weight || '';
                        document.getElementById('edit_fitness').value = s.fitness_level || 0;
                        document.getElementById('edit_speed').value = s.speed || 0;
                        document.getElementById('edit_strength').value = s.strength || 0;
                        document.getElementById('edit_endurance').value = s.endurance || 0;
                        document.getElementById('edit_flexibility').value = s.flexibility || 0;
                        document.getElementById('edit_attendance').value = s.attendance || 0;
                        document.getElementById('edit_notes').value = s.notes || '';
                        
                        document.getElementById('editModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات التلميذ');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات التلميذ');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewStudent(studentId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('students.php?get_student=1&id=' + studentId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const s = data.student;
                        const age = s.birth_date ? calculateAge(s.birth_date) : '-';
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:3rem; background:rgba(45,143,71,0.1); width:80px; height:80px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    ${s.gender === 'female' ? '👩' : '👨'}
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${s.first_name} ${s.last_name}</h4>
                                <div style="display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:4px;">
                                    ${getStatusBadge(s.status)}
                                    ${s.class_name ? `<span class="badge bg-info">📚 ${s.class_name}</span>` : ''}
                                    ${s.education_level ? getLevelBadge(s.education_level) : ''}
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:0.9rem;">
                                <div><span style="color:#94a3b8;">🎂 العمر:</span> <strong style="color:#f1f5f9;">${age} سنة</strong></div>
                                <div><span style="color:#94a3b8;">📏 الطول:</span> <strong style="color:#f1f5f9;">${s.height || '-'} سم</strong></div>
                                <div><span style="color:#94a3b8;">⚖️ الوزن:</span> <strong style="color:#f1f5f9;">${s.weight || '-'} كجم</strong></div>
                                <div><span style="color:#94a3b8;">💪 اللياقة:</span> <strong style="color:#4caf50;">${s.fitness_level || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">⚡ السرعة:</span> <strong style="color:#60a5fa;">${s.speed || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">💪 القوة:</span> <strong style="color:#f59e0b;">${s.strength || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">🏃 التحمل:</span> <strong style="color:#ef4444;">${s.endurance || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">🧘 المرونة:</span> <strong style="color:#8b5cf6;">${s.flexibility || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">📊 الحضور:</span> <strong style="color:#4caf50;">${s.attendance || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">📞 الهاتف:</span> <strong style="color:#f1f5f9;">${s.phone || '-'}</strong></div>
                                ${s.email ? `<div><span style="color:#94a3b8;">📧 البريد:</span> <strong style="color:#f1f5f9;">${s.email}</strong></div>` : ''}
                                ${s.notes ? `<div style="grid-column:1/-1; margin-top:8px;"><span style="color:#94a3b8;">📝 ملاحظات:</span> <strong style="color:#f1f5f9;">${s.notes}</strong></div>` : ''}
                            </div>
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على التلميذ</p>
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
        // DELETE STUDENT
        // ============================================================
        function deleteStudent(studentId, studentName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف التلميذ "${studentName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + studentId;
            }
        }

        // ============================================================
        // HELPER FUNCTIONS
        // ============================================================
        function calculateAge(birthDate) {
            if (!birthDate) return '-';
            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const m = today.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            return age;
        }

        function getStatusBadge(status) {
            const badges = {
                'active': '<span class="badge bg-success">نشط</span>',
                'injured': '<span class="badge bg-danger">مصاب</span>',
                'inactive': '<span class="badge bg-secondary">غير نشط</span>'
            };
            return badges[status] || '<span class="badge bg-secondary">غير محدد</span>';
        }

        function getLevelBadge(level) {
            const badges = {
                'primary': '<span class="badge bg-primary">ابتدائي</span>',
                'middle': '<span class="badge bg-warning text-dark">متوسط</span>',
                'secondary': '<span class="badge bg-success">ثانوي</span>'
            };
            return badges[level] || '<span class="badge bg-secondary">غير محدد</span>';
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

        console.log('👥 FitArabia - Students Management');
        console.log('📊 Total students:', <?= $totalStudents ?>);
        console.log('✅ Active:', <?= $activeStudents ?>);
        console.log('⚠️ Injured:', <?= $injuredStudents ?>);
        console.log('💪 Avg fitness:', <?= $avgFitness ?>);
        console.log('📚 Total classes:', <?= count($classes) ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>