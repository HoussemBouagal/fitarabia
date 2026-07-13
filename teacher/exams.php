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
        CREATE TABLE IF NOT EXISTS tests (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            type ENUM('fitness', 'running', 'flexibility', 'strength', 'speed', 'endurance', 'skill') DEFAULT 'fitness',
            date DATE NOT NULL,
            location VARCHAR(150),
            status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
            max_score INT DEFAULT 100,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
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
            UNIQUE KEY unique_result (test_id, student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS competitions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            type ENUM('athletics', 'football', 'swimming', 'basketball', 'handball', 'volleyball', 'other') DEFAULT 'other',
            education_level ENUM('primary', 'middle', 'secondary') DEFAULT 'secondary',
            date DATE NOT NULL,
            location VARCHAR(150) NOT NULL,
            participants INT DEFAULT 0,
            status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
            description TEXT,
            results TEXT,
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
// جلب الفصول للمعلم
// ============================================================
$classes = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, name, education_level, grade 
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
// جلب التلاميذ للفصل (لنتائج الاختبارات)
// ============================================================
$students = [];
if (isset($_GET['class_id']) && !empty($_GET['class_id'])) {
    $classId = (int)$_GET['class_id'];
    try {
        $stmt = $pdo->prepare("
            SELECT id, first_name, last_name FROM students 
            WHERE class_id = :class_id AND status = 'active'
            ORDER BY first_name
        ");
        $stmt->execute(['class_id' => $classId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $students = [];
    }
}

// ============================================================
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// ========== اختبارات ==========

// === حذف اختبار ===
if (isset($_GET['delete_test']) && isset($_GET['id'])) {
    $testId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT title FROM tests WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->execute(['id' => $testId, 'teacher_id' => $teacherId]);
        $test = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($test) {
            $stmt = $pdo->prepare("DELETE FROM tests WHERE id = :id AND teacher_id = :teacher_id");
            $stmt->execute(['id' => $testId, 'teacher_id' => $teacherId]);
            $message = '✅ تم حذف الاختبار "' . htmlspecialchars($test['title']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ الاختبار غير موجود';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف الاختبار';
        $messageType = 'danger';
    }
}

// === إضافة اختبار جديد ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_test'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);
    $type = $_POST['type'] ?? 'fitness';
    $date = $_POST['date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $maxScore = (int)($_POST['max_score'] ?? 100);
    $status = $_POST['status'] ?? 'upcoming';
    
    if (empty($title) || empty($classId) || empty($date)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO tests (
                    teacher_id, class_id, title, description, type, 
                    date, location, max_score, status
                ) VALUES (
                    :teacher_id, :class_id, :title, :description, :type,
                    :date, :location, :max_score, :status
                )
            ");
            $stmt->execute([
                'teacher_id' => $teacherId,
                'class_id' => $classId,
                'title' => $title,
                'description' => $description,
                'type' => $type,
                'date' => $date,
                'location' => $location,
                'max_score' => $maxScore,
                'status' => $status
            ]);
            $message = '✅ تم إضافة الاختبار "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة الاختبار: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث اختبار ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_test'])) {
    $testId = (int)$_POST['test_id'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);
    $type = $_POST['type'] ?? 'fitness';
    $date = $_POST['date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $maxScore = (int)($_POST['max_score'] ?? 100);
    $status = $_POST['status'] ?? 'upcoming';
    
    if (empty($title) || empty($classId) || empty($date)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE tests SET 
                    class_id = :class_id,
                    title = :title,
                    description = :description,
                    type = :type,
                    date = :date,
                    location = :location,
                    max_score = :max_score,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id AND teacher_id = :teacher_id
            ");
            $stmt->execute([
                'id' => $testId,
                'teacher_id' => $teacherId,
                'class_id' => $classId,
                'title' => $title,
                'description' => $description,
                'type' => $type,
                'date' => $date,
                'location' => $location,
                'max_score' => $maxScore,
                'status' => $status
            ]);
            $message = '✅ تم تحديث الاختبار "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث الاختبار: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تسجيل نتائج اختبار ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_results'])) {
    $testId = (int)$_POST['test_id'];
    $results = $_POST['results'] ?? [];
    
    try {
        // حذف النتائج القديمة
        $stmt = $pdo->prepare("DELETE FROM test_results WHERE test_id = :test_id");
        $stmt->execute(['test_id' => $testId]);
        
        // إدراج النتائج الجديدة
        $inserted = 0;
        foreach ($results as $studentId => $score) {
            $score = (int)$score;
            if ($score > 0) {
                $stmt = $pdo->prepare("
                    INSERT INTO test_results (test_id, student_id, score)
                    VALUES (:test_id, :student_id, :score)
                ");
                $stmt->execute([
                    'test_id' => $testId,
                    'student_id' => $studentId,
                    'score' => $score
                ]);
                $inserted++;
            }
        }
        
        // تحديث حالة الاختبار إلى مكتمل
        $stmt = $pdo->prepare("UPDATE tests SET status = 'completed', updated_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $testId]);
        
        $message = '✅ تم تسجيل ' . $inserted . ' نتيجة بنجاح';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في تسجيل النتائج: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// ========== منافسات ==========

// === حذف منافسة ===
if (isset($_GET['delete_competition']) && isset($_GET['id'])) {
    $compId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT title FROM competitions WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->execute(['id' => $compId, 'teacher_id' => $teacherId]);
        $comp = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($comp) {
            $stmt = $pdo->prepare("DELETE FROM competitions WHERE id = :id AND teacher_id = :teacher_id");
            $stmt->execute(['id' => $compId, 'teacher_id' => $teacherId]);
            $message = '✅ تم حذف المنافسة "' . htmlspecialchars($comp['title']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ المنافسة غير موجودة';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف المنافسة';
        $messageType = 'danger';
    }
}

// === إضافة منافسة جديدة ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_competition'])) {
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? 'other';
    $educationLevel = $_POST['education_level'] ?? 'secondary';
    $date = $_POST['date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $participants = (int)($_POST['participants'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'upcoming';
    
    if (empty($title) || empty($date) || empty($location)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO competitions (
                    teacher_id, title, type, education_level, date, 
                    location, participants, description, status
                ) VALUES (
                    :teacher_id, :title, :type, :education_level, :date,
                    :location, :participants, :description, :status
                )
            ");
            $stmt->execute([
                'teacher_id' => $teacherId,
                'title' => $title,
                'type' => $type,
                'education_level' => $educationLevel,
                'date' => $date,
                'location' => $location,
                'participants' => $participants,
                'description' => $description,
                'status' => $status
            ]);
            $message = '✅ تم إضافة المنافسة "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة المنافسة: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث منافسة ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_competition'])) {
    $compId = (int)$_POST['competition_id'];
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? 'other';
    $educationLevel = $_POST['education_level'] ?? 'secondary';
    $date = $_POST['date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $participants = (int)($_POST['participants'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'upcoming';
    
    if (empty($title) || empty($date) || empty($location)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE competitions SET 
                    title = :title,
                    type = :type,
                    education_level = :education_level,
                    date = :date,
                    location = :location,
                    participants = :participants,
                    description = :description,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id AND teacher_id = :teacher_id
            ");
            $stmt->execute([
                'id' => $compId,
                'teacher_id' => $teacherId,
                'title' => $title,
                'type' => $type,
                'education_level' => $educationLevel,
                'date' => $date,
                'location' => $location,
                'participants' => $participants,
                'description' => $description,
                'status' => $status
            ]);
            $message = '✅ تم تحديث المنافسة "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث المنافسة: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات الاختبارات
// ============================================================
$tests = [];
$totalTests = 0;
$upcomingTests = 0;
$completedTests = 0;
$ongoingTests = 0;

try {
    $stmt = $pdo->prepare("
        SELECT t.*, c.name as class_name, c.education_level 
        FROM tests t
        JOIN classes c ON t.class_id = c.id
        WHERE t.teacher_id = :teacher_id
        ORDER BY t.date DESC
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $tests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalTests = count($tests);
    $upcomingTests = count(array_filter($tests, fn($t) => $t['status'] === 'upcoming'));
    $completedTests = count(array_filter($tests, fn($t) => $t['status'] === 'completed'));
    $ongoingTests = count(array_filter($tests, fn($t) => $t['status'] === 'ongoing'));
    
} catch (PDOException $e) {
    $tests = [];
    $totalTests = 0;
    $upcomingTests = 0;
    $completedTests = 0;
    $ongoingTests = 0;
}

// ============================================================
// جلب بيانات المنافسات
// ============================================================
$competitions = [];
$totalCompetitions = 0;
$upcomingCompetitions = 0;
$completedCompetitions = 0;

try {
    $stmt = $pdo->prepare("
        SELECT * FROM competitions 
        WHERE teacher_id = :teacher_id
        ORDER BY date DESC
    ");
    $stmt->execute(['teacher_id' => $teacherId]);
    $competitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalCompetitions = count($competitions);
    $upcomingCompetitions = count(array_filter($competitions, fn($c) => $c['status'] === 'upcoming'));
    $completedCompetitions = count(array_filter($competitions, fn($c) => $c['status'] === 'completed'));
    
} catch (PDOException $e) {
    $competitions = [];
    $totalCompetitions = 0;
    $upcomingCompetitions = 0;
    $completedCompetitions = 0;
}

// ============================================================
// الحصول على اختبار واحد للعرض (AJAX)
// ============================================================
if (isset($_GET['get_test']) && isset($_GET['id'])) {
    $testId = (int)$_GET['id'];
    $singleTest = null;
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, c.name as class_name, c.education_level 
            FROM tests t
            JOIN classes c ON t.class_id = c.id
            WHERE t.id = :id AND t.teacher_id = :teacher_id
        ");
        $stmt->execute(['id' => $testId, 'teacher_id' => $teacherId]);
        $singleTest = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singleTest = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleTest) {
            echo json_encode(['success' => true, 'test' => $singleTest]);
        } else {
            echo json_encode(['success' => false, 'message' => 'الاختبار غير موجود']);
        }
        exit();
    }
}

// ============================================================
// الحصول على منافسة واحدة للعرض (AJAX)
// ============================================================
if (isset($_GET['get_competition']) && isset($_GET['id'])) {
    $compId = (int)$_GET['id'];
    $singleComp = null;
    try {
        $stmt = $pdo->prepare("SELECT * FROM competitions WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->execute(['id' => $compId, 'teacher_id' => $teacherId]);
        $singleComp = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singleComp = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleComp) {
            echo json_encode(['success' => true, 'competition' => $singleComp]);
        } else {
            echo json_encode(['success' => false, 'message' => 'المنافسة غير موجودة']);
        }
        exit();
    }
}

// ============================================================
// جلب نتائج اختبار
// ============================================================
if (isset($_GET['get_results']) && isset($_GET['id'])) {
    $testId = (int)$_GET['id'];
    $results = [];
    try {
        $stmt = $pdo->prepare("
            SELECT tr.*, s.first_name, s.last_name 
            FROM test_results tr
            JOIN students s ON tr.student_id = s.id
            WHERE tr.test_id = :test_id
            ORDER BY tr.score DESC
        ");
        $stmt->execute(['test_id' => $testId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $results = [];
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'results' => $results]);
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

function getTestTypeBadge($type) {
    $badges = [
        'fitness' => '<span class="badge bg-primary">لياقة</span>',
        'running' => '<span class="badge bg-success">جري</span>',
        'flexibility' => '<span class="badge bg-info">مرونة</span>',
        'strength' => '<span class="badge bg-danger">قوة</span>',
        'speed' => '<span class="badge bg-warning text-dark">سرعة</span>',
        'endurance' => '<span class="badge bg-purple">تحمل</span>',
        'skill' => '<span class="badge bg-secondary">مهارة</span>'
    ];
    return $badges[$type] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getTestStatusBadge($status) {
    $badges = [
        'upcoming' => '<span class="badge bg-primary">قادم</span>',
        'ongoing' => '<span class="badge bg-warning text-dark">جاري</span>',
        'completed' => '<span class="badge bg-success">مكتمل</span>',
        'cancelled' => '<span class="badge bg-danger">ملغي</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getCompetitionTypeBadge($type) {
    $badges = [
        'athletics' => '🏃 ألعاب قوى',
        'football' => '⚽ كرة قدم',
        'swimming' => '🏊 سباحة',
        'basketball' => '🏀 كرة سلة',
        'handball' => '🤾 كرة يد',
        'volleyball' => '🏐 كرة طائرة',
        'other' => '🏅 أخرى'
    ];
    return $badges[$type] ?? '🏅 أخرى';
}

function getCompetitionStatusBadge($status) {
    $badges = [
        'upcoming' => '<span class="badge bg-primary">قادم</span>',
        'ongoing' => '<span class="badge bg-warning text-dark">جاري</span>',
        'completed' => '<span class="badge bg-success">مكتمل</span>',
        'cancelled' => '<span class="badge bg-danger">ملغي</span>'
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

function getLevelLabel($level) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$level] ?? $level;
}

function getGradeLetter($score, $maxScore) {
    if ($maxScore == 0) return '-';
    $percentage = ($score / $maxScore) * 100;
    if ($percentage >= 90) return 'A';
    if ($percentage >= 80) return 'B';
    if ($percentage >= 70) return 'C';
    if ($percentage >= 60) return 'D';
    return 'F';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاختبارات والمنافسات | FitArabia</title>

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

        .exam-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .exam-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .exam-card .exam-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; flex-wrap: wrap; gap: 6px; }
        .exam-card .exam-title { font-weight: 700; font-size: 1rem; color: #f1f5f9; }
        .exam-card .exam-meta { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0; }
        .exam-card .exam-meta .meta { font-size: 0.75rem; color: #94a3b8; }
        .exam-card .exam-details { margin: 8px 0; padding: 8px 0; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .exam-card .exam-details .detail { font-size: 0.8rem; color: #94a3b8; padding: 2px 0; }
        .exam-card .exam-details .detail strong { color: #f1f5f9; }
        .exam-card .exam-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 6px; }
        .exam-card .exam-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .exam-card .exam-footer .actions { display: flex; gap: 6px; }
        .exam-card .exam-footer .actions .btn-action {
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
        .exam-card .exam-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .exam-card .exam-footer .actions .btn-action.danger:hover {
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

        .nav-tabs-custom .nav-link {
            color: #94a3b8;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-family: 'Tajawal', sans-serif;
        }
        .nav-tabs-custom .nav-link:hover { color: #f1f5f9; background: rgba(255,255,255,0.03); }
        .nav-tabs-custom .nav-link.active {
            color: #f1f5f9;
            background: rgba(45,143,71,0.15);
            border-bottom: 2px solid #4caf50;
        }

        .result-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .result-row .student-name { flex: 1; font-weight: 500; color: #f1f5f9; }
        .result-row .student-score { font-weight: 700; color: #4caf50; min-width: 60px; text-align: left; }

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
            .modal-box .form-row { grid-template-columns: 1fr; }
            .stat-card .stat-number { font-size: 1.4rem; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
            .exam-card { padding: 14px; }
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
        <a href="exams.php" class="nav-item active">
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
                <div class="icon">📋</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>الاختبارات والمنافسات</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
                <button class="btn-add" onclick="openAddTestModal()">
                    <i class="fas fa-plus-circle"></i> اختبار جديد
                </button>
                <button class="btn-add" onclick="openAddCompetitionModal()" style="background: linear-gradient(145deg, #b45309, #d97706);">
                    <i class="fas fa-trophy"></i> منافسة جديدة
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
                        <div class="stat-icon">📋</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalTests ?></div>
                        <div class="stat-label">إجمالي الاختبارات</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $upcomingTests ?></div>
                        <div class="stat-label">قادمة</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $completedTests ?></div>
                        <div class="stat-label">مكتملة</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number" style="color:#ffd54f;"><?= $totalCompetitions ?></div>
                        <div class="stat-label">المنافسات</div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs-custom mb-4" style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#testsTab">
                        <i class="fas fa-clipboard-list"></i> الاختبارات
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#competitionsTab">
                        <i class="fas fa-trophy"></i> المنافسات
                    </a>
                </li>
            </ul>

            <div class="tab-content">

                <!-- ===== TESTS TAB ===== -->
                <div class="tab-pane fade show active" id="testsTab">

                    <?php if (empty($tests)): ?>
                        <div class="empty-state">
                            <span class="emoji">📋</span>
                            <h4>لا توجد اختبارات</h4>
                            <p>قم بإضافة اختبار جديد لتقييم تلاميذك</p>
                            <button class="btn btn-outline-success mt-3" onclick="openAddTestModal()">➕ اختبار جديد</button>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($tests as $test): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="exam-card">
                                    <div class="exam-header">
                                        <div>
                                            <div class="exam-title"><?= htmlspecialchars($test['title']) ?></div>
                                            <div class="exam-meta">
                                                <?= getTestTypeBadge($test['type']) ?>
                                                <?= getTestStatusBadge($test['status']) ?>
                                                <?= getLevelBadge($test['education_level'] ?? 'secondary') ?>
                                            </div>
                                        </div>
                                        <div style="font-size: 1.5rem;">📝</div>
                                    </div>

                                    <div class="exam-details">
                                        <div class="detail"><i class="fas fa-chalkboard"></i> الفصل: <strong><?= htmlspecialchars($test['class_name'] ?? 'غير محدد') ?></strong></div>
                                        <div class="detail"><i class="far fa-calendar-alt"></i> التاريخ: <strong><?= formatDate($test['date']) ?></strong></div>
                                        <?php if ($test['location']): ?>
                                        <div class="detail"><i class="fas fa-map-marker-alt"></i> المكان: <strong><?= htmlspecialchars($test['location']) ?></strong></div>
                                        <?php endif; ?>
                                        <div class="detail"><i class="fas fa-star"></i> الدرجة القصوى: <strong><?= $test['max_score'] ?></strong></div>
                                    </div>

                                    <div class="exam-footer">
                                        <div class="info">
                                            <i class="far fa-calendar-alt"></i> <?= formatDate($test['created_at']) ?>
                                        </div>
                                        <div class="actions">
                                            <?php if ($test['status'] === 'upcoming' || $test['status'] === 'ongoing'): ?>
                                            <button class="btn-action" title="تسجيل النتائج" onclick="openResultsModal(<?= $test['id'] ?>, <?= $test['class_id'] ?>)">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <?php endif; ?>
                                            <button class="btn-action" title="عرض النتائج" onclick="viewTestResults(<?= $test['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action" title="تعديل" onclick="openEditTestModal(<?= $test['id'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action danger" title="حذف" onclick="deleteTest(<?= $test['id'] ?>, '<?= htmlspecialchars($test['title']) ?>')">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                            عرض <?= count($tests) ?> اختبار
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ===== COMPETITIONS TAB ===== -->
                <div class="tab-pane fade" id="competitionsTab">

                    <?php if (empty($competitions)): ?>
                        <div class="empty-state">
                            <span class="emoji">🏆</span>
                            <h4>لا توجد منافسات</h4>
                            <p>قم بإضافة منافسة جديدة لتشجيع التلاميذ</p>
                            <button class="btn btn-outline-warning mt-3" onclick="openAddCompetitionModal()">🏆 منافسة جديدة</button>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($competitions as $comp): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="exam-card" style="border-color: rgba(255,193,7,0.1);">
                                    <div class="exam-header">
                                        <div>
                                            <div class="exam-title"><?= htmlspecialchars($comp['title']) ?></div>
                                            <div class="exam-meta">
                                                <span class="badge bg-warning text-dark"><?= getCompetitionTypeBadge($comp['type']) ?></span>
                                                <?= getCompetitionStatusBadge($comp['status']) ?>
                                                <?= getLevelBadge($comp['education_level'] ?? 'secondary') ?>
                                            </div>
                                        </div>
                                        <div style="font-size: 1.5rem;">🏆</div>
                                    </div>

                                    <div class="exam-details">
                                        <div class="detail"><i class="far fa-calendar-alt"></i> التاريخ: <strong><?= formatDate($comp['date']) ?></strong></div>
                                        <div class="detail"><i class="fas fa-map-marker-alt"></i> المكان: <strong><?= htmlspecialchars($comp['location']) ?></strong></div>
                                        <div class="detail"><i class="fas fa-user"></i> المشاركون: <strong><?= $comp['participants'] ?></strong></div>
                                        <?php if ($comp['description']): ?>
                                        <div class="detail"><i class="fas fa-align-left"></i> <?= nl2br(htmlspecialchars(substr($comp['description'], 0, 60) . (strlen($comp['description']) > 60 ? '...' : ''))) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="exam-footer">
                                        <div class="info">
                                            <i class="far fa-calendar-alt"></i> <?= formatDate($comp['created_at']) ?>
                                        </div>
                                        <div class="actions">
                                            <button class="btn-action" title="عرض التفاصيل" onclick="viewCompetition(<?= $comp['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action" title="تعديل" onclick="openEditCompetitionModal(<?= $comp['id'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action danger" title="حذف" onclick="deleteCompetition(<?= $comp['id'] ?>, '<?= htmlspecialchars($comp['title']) ?>')">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                            عرض <?= count($competitions) ?> منافسة
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح للاختبارات والمنافسات
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📋 خطط للاختبارات مسبقاً مع تحديد الأهداف
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            🏆 شجع التلاميذ على المشاركة في المنافسات
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 حلل نتائج الاختبارات لتحسين الأداء
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: إضافة اختبار ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="addTestModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-plus-circle"></i> إضافة اختبار جديد</div>
            <form method="POST" action="">
                <input type="hidden" name="add_test" value="1">

                <div class="mb-3">
                    <label class="form-label">عنوان الاختبار <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="مثال: اختبار اللياقة البدنية" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">الفصل <span class="text-danger">*</span></label>
                    <select name="class_id" class="form-select" required>
                        <option value="">اختر الفصل</option>
                        <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['id'] ?>">
                            <?= htmlspecialchars($class['name']) ?> 
                            (<?= getLevelLabel($class['education_level'] ?? 'secondary') ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">نوع الاختبار</label>
                        <select name="type" class="form-select">
                            <option value="fitness">لياقة بدنية</option>
                            <option value="running">جري</option>
                            <option value="flexibility">مرونة</option>
                            <option value="strength">قوة</option>
                            <option value="speed">سرعة</option>
                            <option value="endurance">تحمل</option>
                            <option value="skill">مهارة</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المكان</label>
                        <input type="text" name="location" class="form-control" placeholder="مثال: ملعب المدرسة">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الدرجة القصوى</label>
                        <input type="number" name="max_score" class="form-control" value="100" min="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="وصف تفصيلي للاختبار..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="upcoming">قادم</option>
                        <option value="ongoing">جاري</option>
                        <option value="completed">مكتمل</option>
                        <option value="cancelled">ملغي</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddTestModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: تعديل اختبار ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="editTestModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل الاختبار</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_test" value="1">
                <input type="hidden" name="test_id" id="edit_test_id">

                <div class="mb-3">
                    <label class="form-label">عنوان الاختبار <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="edit_test_title" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">الفصل <span class="text-danger">*</span></label>
                    <select name="class_id" id="edit_test_class" class="form-select" required>
                        <option value="">اختر الفصل</option>
                        <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['id'] ?>">
                            <?= htmlspecialchars($class['name']) ?> 
                            (<?= getLevelLabel($class['education_level'] ?? 'secondary') ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">نوع الاختبار</label>
                        <select name="type" id="edit_test_type" class="form-select">
                            <option value="fitness">لياقة بدنية</option>
                            <option value="running">جري</option>
                            <option value="flexibility">مرونة</option>
                            <option value="strength">قوة</option>
                            <option value="speed">سرعة</option>
                            <option value="endurance">تحمل</option>
                            <option value="skill">مهارة</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="edit_test_date" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المكان</label>
                        <input type="text" name="location" id="edit_test_location" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الدرجة القصوى</label>
                        <input type="number" name="max_score" id="edit_test_max_score" class="form-control" min="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" id="edit_test_description" class="form-control" rows="3"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">الحالة</label>
                    <select name="status" id="edit_test_status" class="form-select">
                        <option value="upcoming">قادم</option>
                        <option value="ongoing">جاري</option>
                        <option value="completed">مكتمل</option>
                        <option value="cancelled">ملغي</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditTestModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: تسجيل نتائج الاختبار ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="resultsModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-pen"></i> تسجيل النتائج</div>
            <form method="POST" action="">
                <input type="hidden" name="save_results" value="1">
                <input type="hidden" name="test_id" id="results_test_id">

                <div id="resultsStudentsList" style="max-height: 400px; overflow-y: auto;">
                    <div class="text-center py-4">
                        <div class="spinner-border text-success" role="status">
                            <span class="visually-hidden">جاري التحميل...</span>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ النتائج</button>
                    <button type="button" class="btn-cancel" onclick="closeResultsModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: عرض نتائج الاختبار ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="viewResultsModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-chart-bar"></i> نتائج الاختبار</div>
            <div id="viewResultsContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>
            <button class="btn btn-outline-secondary w-100 mt-3" onclick="closeViewResultsModal()" style="border-radius:12px; padding:12px; font-family:'Tajawal', sans-serif;">
                إغلاق
            </button>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: إضافة منافسة ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="addCompetitionModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-trophy"></i> إضافة منافسة جديدة</div>
            <form method="POST" action="">
                <input type="hidden" name="add_competition" value="1">

                <div class="mb-3">
                    <label class="form-label">عنوان المنافسة <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="مثال: بطولة ولاية عنابة للجري" required>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">نوع المنافسة</label>
                        <select name="type" class="form-select">
                            <option value="athletics">🏃 ألعاب قوى</option>
                            <option value="football">⚽ كرة قدم</option>
                            <option value="swimming">🏊 سباحة</option>
                            <option value="basketball">🏀 كرة سلة</option>
                            <option value="handball">🤾 كرة يد</option>
                            <option value="volleyball">🏐 كرة طائرة</option>
                            <option value="other">🏅 أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المرحلة التعليمية</label>
                        <select name="education_level" class="form-select">
                            <option value="primary">ابتدائي</option>
                            <option value="middle">متوسط</option>
                            <option value="secondary" selected>ثانوي</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المكان <span class="text-danger">*</span></label>
                        <input type="text" name="location" class="form-control" placeholder="مثال: ملعب 19 ماي 1956" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">عدد المشاركين</label>
                        <input type="number" name="participants" class="form-control" value="0" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" class="form-select">
                            <option value="upcoming">قادم</option>
                            <option value="ongoing">جاري</option>
                            <option value="completed">مكتمل</option>
                            <option value="cancelled">ملغي</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="وصف تفصيلي للمنافسة..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddCompetitionModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: تعديل منافسة ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="editCompetitionModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل المنافسة</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_competition" value="1">
                <input type="hidden" name="competition_id" id="edit_competition_id">

                <div class="mb-3">
                    <label class="form-label">عنوان المنافسة <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="edit_comp_title" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">نوع المنافسة</label>
                        <select name="type" id="edit_comp_type" class="form-select">
                            <option value="athletics">🏃 ألعاب قوى</option>
                            <option value="football">⚽ كرة قدم</option>
                            <option value="swimming">🏊 سباحة</option>
                            <option value="basketball">🏀 كرة سلة</option>
                            <option value="handball">🤾 كرة يد</option>
                            <option value="volleyball">🏐 كرة طائرة</option>
                            <option value="other">🏅 أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المرحلة التعليمية</label>
                        <select name="education_level" id="edit_comp_level" class="form-select">
                            <option value="primary">ابتدائي</option>
                            <option value="middle">متوسط</option>
                            <option value="secondary">ثانوي</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="edit_comp_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المكان <span class="text-danger">*</span></label>
                        <input type="text" name="location" id="edit_comp_location" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">عدد المشاركين</label>
                        <input type="number" name="participants" id="edit_comp_participants" class="form-control" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" id="edit_comp_status" class="form-select">
                            <option value="upcoming">قادم</option>
                            <option value="ongoing">جاري</option>
                            <option value="completed">مكتمل</option>
                            <option value="cancelled">ملغي</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" id="edit_comp_description" class="form-control" rows="3"></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditCompetitionModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== MODAL: عرض تفاصيل المنافسة ===== -->
    <!-- ============================================================ -->
    <div class="modal-overlay" id="viewCompetitionModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-info-circle"></i> تفاصيل المنافسة</div>
            <div id="viewCompetitionContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>
            <button class="btn btn-outline-secondary w-100 mt-3" onclick="closeViewCompetitionModal()" style="border-radius:12px; padding:12px; font-family:'Tajawal', sans-serif;">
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
        // TESTS MODALS
        // ============================================================
        function openAddTestModal() {
            document.getElementById('addTestModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeAddTestModal() {
            document.getElementById('addTestModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        function openEditTestModal(testId) {
            fetch('exams.php?get_test=1&id=' + testId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const t = data.test;
                        document.getElementById('edit_test_id').value = t.id;
                        document.getElementById('edit_test_title').value = t.title || '';
                        document.getElementById('edit_test_class').value = t.class_id || '';
                        document.getElementById('edit_test_type').value = t.type || 'fitness';
                        document.getElementById('edit_test_date').value = t.date || '';
                        document.getElementById('edit_test_location').value = t.location || '';
                        document.getElementById('edit_test_max_score').value = t.max_score || 100;
                        document.getElementById('edit_test_description').value = t.description || '';
                        document.getElementById('edit_test_status').value = t.status || 'upcoming';
                        
                        document.getElementById('editTestModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات الاختبار');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات الاختبار');
                });
        }

        function closeEditTestModal() {
            document.getElementById('editTestModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        function deleteTest(testId, testName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف الاختبار "${testName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete_test=1&id=' + testId;
            }
        }

        // ============================================================
        // RESULTS MODAL
        // ============================================================
        function openResultsModal(testId, classId) {
            document.getElementById('results_test_id').value = testId;
            document.getElementById('resultsModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            // جلب تلاميذ الفصل
            fetch('exams.php?class_id=' + classId)
                .then(response => response.text())
                .then(html => {
                    // استخراج التلاميذ من الصفحة الحالية
                    fetch('exams.php?get_results=1&id=' + testId + '&ajax=1')
                        .then(res => res.json())
                        .then(data => {
                            const existingResults = {};
                            if (data.success) {
                                data.results.forEach(r => {
                                    existingResults[r.student_id] = r.score;
                                });
                            }
                            
                            // عرض تلاميذ الفصل مع حقول الدرجات
                            const studentsList = document.getElementById('resultsStudentsList');
                            // هنا يجب جلب تلاميذ الفصل من قاعدة البيانات
                            // سنستخدم طلب AJAX آخر لجلب التلاميذ
                            fetch('exams.php?get_students=1&class_id=' + classId + '&ajax=1')
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success && data.students.length > 0) {
                                        let html = '';
                                        data.students.forEach(s => {
                                            const score = existingResults[s.id] || '';
                                            html += `
                                                <div class="result-row">
                                                    <span class="student-name">${s.first_name} ${s.last_name}</span>
                                                    <input type="number" name="results[${s.id}]" class="form-control" style="width:80px; display:inline-block; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:4px 8px; color:#f1f5f9;" value="${score}" min="0" max="100">
                                                </div>
                                            `;
                                        });
                                        studentsList.innerHTML = html;
                                    } else {
                                        studentsList.innerHTML = `
                                            <div class="text-center py-4">
                                                <span style="font-size:2rem;">👤</span>
                                                <p style="color:#94a3b8;">لا يوجد تلاميذ في هذا الفصل</p>
                                            </div>
                                        `;
                                    }
                                })
                                .catch(error => {
                                    studentsList.innerHTML = `
                                        <div class="text-center py-4">
                                            <span style="font-size:2rem;">❌</span>
                                            <p style="color:#ef4444;">حدث خطأ في جلب التلاميذ</p>
                                        </div>
                                    `;
                                });
                        });
                })
                .catch(error => {
                    document.getElementById('resultsStudentsList').innerHTML = `
                        <div class="text-center py-4">
                            <span style="font-size:2rem;">❌</span>
                            <p style="color:#ef4444;">حدث خطأ في تحميل البيانات</p>
                        </div>
                    `;
                });
        }

        function closeResultsModal() {
            document.getElementById('resultsModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW RESULTS MODAL
        // ============================================================
        function viewTestResults(testId) {
            document.getElementById('viewResultsModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('exams.php?get_results=1&id=' + testId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.results.length > 0) {
                        let html = `
                            <div style="margin-bottom:12px;">
                                <div class="result-row" style="border-bottom:2px solid rgba(255,255,255,0.1);">
                                    <span class="student-name" style="font-weight:700;color:#94a3b8;">التلميذ</span>
                                    <span style="font-weight:700;color:#94a3b8;min-width:60px;text-align:left;">الدرجة</span>
                                </div>
                        `;
                        data.results.forEach(r => {
                            html += `
                                <div class="result-row">
                                    <span class="student-name">${r.first_name} ${r.last_name}</span>
                                    <span class="student-score">${r.score}</span>
                                </div>
                            `;
                        });
                        html += '</div>';
                        document.getElementById('viewResultsContent').innerHTML = html;
                    } else {
                        document.getElementById('viewResultsContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:2rem;">📊</span>
                                <p style="color:#94a3b8;">لا توجد نتائج مسجلة</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('viewResultsContent').innerHTML = `
                        <div class="text-center py-4">
                            <span style="font-size:2rem;">❌</span>
                            <p style="color:#ef4444;">حدث خطأ في جلب النتائج</p>
                        </div>
                    `;
                });
        }

        function closeViewResultsModal() {
            document.getElementById('viewResultsModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // COMPETITIONS MODALS
        // ============================================================
        function openAddCompetitionModal() {
            document.getElementById('addCompetitionModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeAddCompetitionModal() {
            document.getElementById('addCompetitionModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        function openEditCompetitionModal(compId) {
            fetch('exams.php?get_competition=1&id=' + compId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const c = data.competition;
                        document.getElementById('edit_competition_id').value = c.id;
                        document.getElementById('edit_comp_title').value = c.title || '';
                        document.getElementById('edit_comp_type').value = c.type || 'other';
                        document.getElementById('edit_comp_level').value = c.education_level || 'secondary';
                        document.getElementById('edit_comp_date').value = c.date || '';
                        document.getElementById('edit_comp_location').value = c.location || '';
                        document.getElementById('edit_comp_participants').value = c.participants || 0;
                        document.getElementById('edit_comp_description').value = c.description || '';
                        document.getElementById('edit_comp_status').value = c.status || 'upcoming';
                        
                        document.getElementById('editCompetitionModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات المنافسة');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات المنافسة');
                });
        }

        function closeEditCompetitionModal() {
            document.getElementById('editCompetitionModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        function deleteCompetition(compId, compName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف المنافسة "${compName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete_competition=1&id=' + compId;
            }
        }

        function viewCompetition(compId) {
            document.getElementById('viewCompetitionModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('exams.php?get_competition=1&id=' + compId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const c = data.competition;
                        const typeLabels = {
                            'athletics': '🏃 ألعاب قوى',
                            'football': '⚽ كرة قدم',
                            'swimming': '🏊 سباحة',
                            'basketball': '🏀 كرة سلة',
                            'handball': '🤾 كرة يد',
                            'volleyball': '🏐 كرة طائرة',
                            'other': '🏅 أخرى'
                        };
                        const statusLabels = {
                            'upcoming': 'قادم',
                            'ongoing': 'جاري',
                            'completed': 'مكتمل',
                            'cancelled': 'ملغي'
                        };
                        const levelLabels = {
                            'primary': 'ابتدائي',
                            'middle': 'متوسط',
                            'secondary': 'ثانوي'
                        };
                        
                        document.getElementById('viewCompetitionContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:4rem; background:rgba(255,193,7,0.1); width:100px; height:100px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    🏆
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${c.title}</h4>
                                <div style="display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:4px;">
                                    <span class="badge bg-warning text-dark">${typeLabels[c.type] || c.type}</span>
                                    <span class="badge ${c.status === 'completed' ? 'bg-success' : c.status === 'upcoming' ? 'bg-primary' : c.status === 'ongoing' ? 'bg-warning text-dark' : 'bg-danger'}">${statusLabels[c.status] || c.status}</span>
                                    <span class="badge bg-info">${levelLabels[c.education_level] || 'ثانوي'}</span>
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.9rem;">
                                <div><span style="color:#94a3b8;">📅 التاريخ:</span> <strong style="color:#f1f5f9;">${new Date(c.date).toLocaleDateString('ar-EG')}</strong></div>
                                <div><span style="color:#94a3b8;">📍 المكان:</span> <strong style="color:#f1f5f9;">${c.location}</strong></div>
                                <div><span style="color:#94a3b8;">👥 المشاركون:</span> <strong style="color:#f1f5f9;">${c.participants}</strong></div>
                                <div><span style="color:#94a3b8;">📅 تاريخ الإضافة:</span> <strong style="color:#f1f5f9;">${new Date(c.created_at).toLocaleDateString('ar-EG')}</strong></div>
                            </div>
                            ${c.description ? `<div style="margin-top:12px; padding:12px; background:rgba(255,255,255,0.03); border-radius:8px; color:#94a3b8; font-size:0.85rem;">📝 ${c.description}</div>` : ''}
                        `;
                    } else {
                        document.getElementById('viewCompetitionContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على المنافسة</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('viewCompetitionContent').innerHTML = `
                        <div class="text-center py-4">
                            <span style="font-size:3rem;">❌</span>
                            <p style="color:#ef4444;">حدث خطأ في جلب البيانات</p>
                        </div>
                    `;
                });
        }

        function closeViewCompetitionModal() {
            document.getElementById('viewCompetitionModal').classList.remove('open');
            document.body.style.overflow = '';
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

        console.log('📋 FitArabia - Exams & Competitions');
        console.log('📊 Tests:', <?= $totalTests ?>);
        console.log('🏆 Competitions:', <?= $totalCompetitions ?>);
        console.log('⏳ Upcoming tests:', <?= $upcomingTests ?>);
        console.log('✅ Completed tests:', <?= $completedTests ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>