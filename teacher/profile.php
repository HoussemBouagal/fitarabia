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
// إنشاء جدول teachers إذا لم يكن موجوداً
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
} catch (PDOException $e) {}

// ============================================================
// جلب بيانات الأستاذ
// ============================================================
$teacher = null;
$isNewTeacher = false;

try {
    $stmt = $pdo->prepare("
        SELECT t.*, u.email, u.full_name 
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE t.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        $isNewTeacher = true;
        $teacher = [
            'id' => null,
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => '',
            'specialization' => '',
            'school' => '',
            'school_type' => 'secondary',
            'city' => '',
            'wilaya' => '',
            'experience_years' => 0,
            'phone' => '',
            'bio' => '',
            'profile_image' => null,
            'email' => $_SESSION['user_email'] ?? '',
            'full_name' => $userName
        ];
    }
} catch (PDOException $e) {
    $teacher = [
        'id' => null,
        'user_id' => $userId,
        'first_name' => $userName,
        'last_name' => '',
        'specialization' => '',
        'school' => '',
        'school_type' => 'secondary',
        'city' => '',
        'wilaya' => '',
        'experience_years' => 0,
        'phone' => '',
        'bio' => '',
        'email' => $_SESSION['user_email'] ?? '',
        'full_name' => $userName
    ];
    $isNewTeacher = true;
}

// ============================================================
// معالجة تحديث الملف الشخصي
// ============================================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $school = trim($_POST['school'] ?? '');
    $schoolType = $_POST['school_type'] ?? 'secondary';
    $city = trim($_POST['city'] ?? '');
    $wilaya = trim($_POST['wilaya'] ?? '');
    $experienceYears = (int)($_POST['experience_years'] ?? 0);
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    if (empty($firstName) || empty($lastName)) {
        $message = '❌ الرجاء إدخال الاسم الأول واسم العائلة';
        $messageType = 'danger';
    } else {
        try {
            if ($isNewTeacher || !$teacher['id']) {
                $stmt = $pdo->prepare("
                    INSERT INTO teachers (
                        user_id, first_name, last_name, specialization, school,
                        school_type, city, wilaya, experience_years, phone, bio
                    ) VALUES (
                        :user_id, :first_name, :last_name, :specialization, :school,
                        :school_type, :city, :wilaya, :experience_years, :phone, :bio
                    )
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'specialization' => $specialization,
                    'school' => $school,
                    'school_type' => $schoolType,
                    'city' => $city,
                    'wilaya' => $wilaya,
                    'experience_years' => $experienceYears,
                    'phone' => $phone,
                    'bio' => $bio
                ]);
                $teacher['id'] = $pdo->lastInsertId();
                $isNewTeacher = false;
            } else {
                $stmt = $pdo->prepare("
                    UPDATE teachers SET 
                        first_name = :first_name,
                        last_name = :last_name,
                        specialization = :specialization,
                        school = :school,
                        school_type = :school_type,
                        city = :city,
                        wilaya = :wilaya,
                        experience_years = :experience_years,
                        phone = :phone,
                        bio = :bio,
                        updated_at = NOW()
                    WHERE user_id = :user_id
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'specialization' => $specialization,
                    'school' => $school,
                    'school_type' => $schoolType,
                    'city' => $city,
                    'wilaya' => $wilaya,
                    'experience_years' => $experienceYears,
                    'phone' => $phone,
                    'bio' => $bio
                ]);
            }
            
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            
            $teacher['first_name'] = $firstName;
            $teacher['last_name'] = $lastName;
            $teacher['specialization'] = $specialization;
            $teacher['school'] = $school;
            $teacher['school_type'] = $schoolType;
            $teacher['city'] = $city;
            $teacher['wilaya'] = $wilaya;
            $teacher['experience_years'] = $experienceYears;
            $teacher['phone'] = $phone;
            $teacher['bio'] = $bio;
            $teacher['full_name'] = $firstName . ' ' . $lastName;
            
            $message = '✅ تم تحديث الملف الشخصي بنجاح';
            $messageType = 'success';
            
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث الملف الشخصي: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function getSchoolTypeLabel($type) {
    $labels = [
        'primary' => 'ابتدائي',
        'middle' => 'متوسط',
        'secondary' => 'ثانوي'
    ];
    return $labels[$type] ?? $type;
}

function getSchoolTypeBadge($type) {
    $badges = [
        'primary' => '<span class="badge bg-primary">ابتدائي</span>',
        'middle' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'secondary' => '<span class="badge bg-success">ثانوي</span>'
    ];
    return $badges[$type] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

// حساب عدد التلاميذ
$studentsCount = 0;
try {
    if ($teacher['id']) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :teacher_id");
        $stmt->execute(['teacher_id' => $teacher['id']]);
        $studentsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    }
} catch (PDOException $e) {
    $studentsCount = 0;
}

// حساب عدد الفصول
$classesCount = 0;
try {
    if ($teacher['id']) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = :teacher_id");
        $stmt->execute(['teacher_id' => $teacher['id']]);
        $classesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    }
} catch (PDOException $e) {
    $classesCount = 0;
}

// حساب عدد الاختبارات
$testsCount = 0;
try {
    if ($teacher['id']) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tests WHERE teacher_id = :teacher_id");
        $stmt->execute(['teacher_id' => $teacher['id']]);
        $testsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    }
} catch (PDOException $e) {
    $testsCount = 0;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي للأستاذ | FitArabia</title>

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

        .container-custom { max-width: 800px; margin: 0 auto; padding: 20px 16px; }

        .profile-card {
            background: #1e293b;
            border-radius: 20px;
            padding: 24px 28px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 20px;
            transition: 0.3s;
        }
        .profile-card:hover { border-color: rgba(255,255,255,0.08); }

        .profile-card .card-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #f1f5f9;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .profile-card .card-title i { color: #4caf50; }

        .avatar-section {
            text-align: center;
            margin-bottom: 24px;
        }

        .avatar-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a237e, #283593);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 3.5rem;
            color: white;
            border: 4px solid rgba(76,175,80,0.3);
            box-shadow: 0 8px 30px rgba(26,35,126,0.2);
        }

        .avatar-section .name {
            font-size: 1.5rem;
            font-weight: 800;
            color: #f1f5f9;
        }
        .avatar-section .role {
            color: #94a3b8;
            font-size: 0.9rem;
        }
        .avatar-section .email {
            color: #64748b;
            font-size: 0.85rem;
            margin-top: 4px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        .stats-grid .stat-item {
            text-align: center;
            padding: 12px;
            background: rgba(255,255,255,0.03);
            border-radius: 12px;
        }
        .stats-grid .stat-item .number { font-size: 1.6rem; font-weight: 900; color: #f1f5f9; }
        .stats-grid .stat-item .label { font-size: 0.7rem; color: #94a3b8; }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.04);
        }
        .info-row:last-child { border-bottom: none; }

        .info-row .label {
            color: #94a3b8;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-row .label i { width: 20px; color: #4caf50; }
        .info-row .value {
            color: #f1f5f9;
            font-weight: 500;
            font-size: 0.9rem;
            text-align: left;
        }
        .info-row .value .empty { color: #64748b; font-weight: 400; }

        .form-label {
            color: #94a3b8;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 4px;
        }

        .form-control, .form-select {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 10px 14px;
            color: #f1f5f9;
            font-size: 0.9rem;
            font-family: 'Tajawal', sans-serif;
            transition: 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
            background: rgba(255,255,255,0.08);
            color: #f1f5f9;
        }
        .form-control::placeholder { color: #64748b; }
        .form-select option { background: #1e293b; color: #f1f5f9; }
        textarea.form-control { resize: vertical; min-height: 80px; }

        .btn-edit {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border: none;
            border-radius: 14px;
            padding: 12px 24px;
            color: white;
            font-weight: 700;
            transition: 0.25s;
            box-shadow: 0 4px 15px rgba(45,143,71,0.25);
            font-family: 'Tajawal', sans-serif;
            width: 100%;
        }
        .btn-edit:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(45,143,71,0.35); color: white; }

        .btn-save {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            border: none;
            border-radius: 14px;
            padding: 14px;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            transition: 0.25s;
            box-shadow: 0 4px 15px rgba(45,143,71,0.25);
            font-family: 'Tajawal', sans-serif;
            width: 100%;
        }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(45,143,71,0.35); color: white; }

        .btn-cancel {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 14px;
            padding: 14px;
            color: #94a3b8;
            font-weight: 600;
            transition: 0.25s;
            font-family: 'Tajawal', sans-serif;
            width: 100%;
        }
        .btn-cancel:hover { background: rgba(255,255,255,0.1); color: #f1f5f9; }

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
        .modal-box .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .modal-actions { display: flex; gap: 12px; margin-top: 20px; }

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
            .profile-card { padding: 18px 16px; }
            .stats-grid { grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .stats-grid .stat-item .number { font-size: 1.3rem; }
            .modal-box .form-row { grid-template-columns: 1fr; }
            .avatar-circle { width: 90px; height: 90px; font-size: 2.8rem; }
            .avatar-section .name { font-size: 1.2rem; }
        }

        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stats-grid { grid-template-columns: repeat(3, 1fr); gap: 6px; }
            .stats-grid .stat-item { padding: 8px; }
            .stats-grid .stat-item .number { font-size: 1.1rem; }
            .info-row { flex-direction: column; align-items: flex-start; gap: 4px; }
            .info-row .value { text-align: right; width: 100%; }
            .modal-box { padding: 20px 16px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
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
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-alt"></i> التقارير
        </a>
        <a href="profile.php" class="nav-item active">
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

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== HEADER ===== -->
        <header class="header">
            <div class="brand">
                <div class="icon">👤</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>الملف الشخصي</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 أستاذ</span>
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

            <!-- ===== PROFILE CARD ===== -->
            <div class="profile-card">
                <div class="avatar-section">
                    <div class="avatar-circle">
                        <?= ($teacher['first_name'] ?? 'م') ? mb_substr($teacher['first_name'] ?? 'م', 0, 1) : '👤' ?>
                    </div>
                    <div class="name"><?= htmlspecialchars($teacher['first_name'] ?? '') . ' ' . htmlspecialchars($teacher['last_name'] ?? '') ?></div>
                    <div class="role">
                        أستاذ <?= htmlspecialchars($teacher['specialization'] ?? 'التربية البدنية') ?>
                        <?= getSchoolTypeBadge($teacher['school_type'] ?? 'secondary') ?>
                    </div>
                    <div class="email"><?= htmlspecialchars($teacher['email'] ?? '') ?></div>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="number"><?= $studentsCount ?></div>
                        <div class="label">👥 تلاميذ</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?= $classesCount ?></div>
                        <div class="label">🏫 فصول</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?= $testsCount ?></div>
                        <div class="label">📋 اختبارات</div>
                    </div>
                </div>
            </div>

            <!-- ===== INFORMATION CARD ===== -->
            <div class="profile-card">
                <div class="card-title">
                    <i class="fas fa-info-circle"></i> المعلومات الشخصية
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-user"></i> الاسم الكامل</span>
                    <span class="value"><?= htmlspecialchars($teacher['first_name'] ?? '') . ' ' . htmlspecialchars($teacher['last_name'] ?? '') ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-envelope"></i> البريد الإلكتروني</span>
                    <span class="value"><?= htmlspecialchars($teacher['email'] ?? '') ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-phone"></i> رقم الهاتف</span>
                    <span class="value"><?= !empty($teacher['phone']) ? htmlspecialchars($teacher['phone']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-tag"></i> التخصص</span>
                    <span class="value"><?= !empty($teacher['specialization']) ? htmlspecialchars($teacher['specialization']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-school"></i> المدرسة</span>
                    <span class="value"><?= !empty($teacher['school']) ? htmlspecialchars($teacher['school']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-graduation-cap"></i> المرحلة التعليمية</span>
                    <span class="value"><?= getSchoolTypeLabel($teacher['school_type'] ?? 'secondary') ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-map-marker-alt"></i> المدينة</span>
                    <span class="value"><?= !empty($teacher['city']) ? htmlspecialchars($teacher['city']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-map"></i> الولاية</span>
                    <span class="value"><?= !empty($teacher['wilaya']) ? htmlspecialchars($teacher['wilaya']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-clock"></i> سنوات الخبرة</span>
                    <span class="value"><?= $teacher['experience_years'] > 0 ? $teacher['experience_years'] . ' سنة' : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <?php if (!empty($teacher['bio'])): ?>
                <div class="info-row" style="flex-direction:column; align-items:stretch; gap:6px;">
                    <span class="label"><i class="fas fa-align-left"></i> السيرة الذاتية</span>
                    <span class="value" style="white-space:pre-wrap; line-height:1.7;"><?= nl2br(htmlspecialchars($teacher['bio'])) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- ===== EDIT BUTTON ===== -->
            <button class="btn-edit" onclick="openEditModal()">
                <i class="fas fa-edit"></i> تعديل الملف الشخصي
            </button>

        </div>

    </div>

    <!-- ===== MODAL: تعديل الملف الشخصي ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل الملف الشخصي</div>

            <form method="POST" action="">
                <input type="hidden" name="update_profile" value="1">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control" 
                               value="<?= htmlspecialchars($teacher['first_name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" 
                               value="<?= htmlspecialchars($teacher['last_name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="text" name="phone" class="form-control" 
                           value="<?= htmlspecialchars($teacher['phone'] ?? '') ?>" placeholder="مثال: 0555123456">
                </div>

                <div class="mb-3">
                    <label class="form-label">التخصص</label>
                    <input type="text" name="specialization" class="form-control" 
                           value="<?= htmlspecialchars($teacher['specialization'] ?? '') ?>" placeholder="مثال: التربية البدنية و الرياضية">
                </div>

                <div class="mb-3">
                    <label class="form-label">المدرسة</label>
                    <input type="text" name="school" class="form-control" 
                           value="<?= htmlspecialchars($teacher['school'] ?? '') ?>" placeholder="مثال: ثانوية الشهيد العربي بن مهيدي">
                </div>

                <div class="mb-3">
                    <label class="form-label">المرحلة التعليمية</label>
                    <select name="school_type" class="form-select">
                        <option value="primary" <?= ($teacher['school_type'] ?? 'secondary') === 'primary' ? 'selected' : '' ?>>ابتدائي</option>
                        <option value="middle" <?= ($teacher['school_type'] ?? 'secondary') === 'middle' ? 'selected' : '' ?>>متوسط</option>
                        <option value="secondary" <?= ($teacher['school_type'] ?? 'secondary') === 'secondary' ? 'selected' : '' ?>>ثانوي</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المدينة</label>
                        <input type="text" name="city" class="form-control" 
                               value="<?= htmlspecialchars($teacher['city'] ?? '') ?>" placeholder="مثال: عنابة">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الولاية</label>
                        <input type="text" name="wilaya" class="form-control" 
                               value="<?= htmlspecialchars($teacher['wilaya'] ?? '') ?>" placeholder="مثال: عنابة">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">سنوات الخبرة</label>
                    <input type="number" name="experience_years" class="form-control" 
                           value="<?= $teacher['experience_years'] ?? 0 ?>" min="0" max="50" placeholder="0">
                </div>

                <div class="mb-3">
                    <label class="form-label">السيرة الذاتية</label>
                    <textarea name="bio" class="form-control" rows="4" 
                              placeholder="أدخل سيرتك الذاتية وخبراتك التدريبية..."><?= htmlspecialchars($teacher['bio'] ?? '') ?></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">إلغاء</button>
                </div>
            </form>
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
        // EDIT MODAL
        // ============================================================
        function openEditModal() {
            document.getElementById('editModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // Close modal on overlay click
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });

        console.log('👤 FitArabia - Teacher Profile');
        console.log('👨‍🏫 Teacher:', <?= json_encode($teacher['first_name'] ?? '') ?>);
        console.log('👥 Students:', <?= $studentsCount ?>);
        console.log('🏫 Classes:', <?= $classesCount ?>);
        console.log('📋 Tests:', <?= $testsCount ?>);
        console.log('📖 School type:', <?= json_encode($teacher['school_type'] ?? 'secondary') ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>