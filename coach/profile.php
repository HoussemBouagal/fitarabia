<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول وصلاحيات المدرب
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'coach') {
    header("Location: ../user/dashboard.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'مدرب');
$userEmail = htmlspecialchars($_SESSION['user_email'] ?? '');

// ============================================================
// إنشاء جدول coaches إذا لم يكن موجوداً
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coaches (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            specialization VARCHAR(100),
            coaching_license VARCHAR(50),
            club VARCHAR(100),
            city VARCHAR(50),
            wilaya VARCHAR(50),
            experience_years INT DEFAULT 0,
            profile_image VARCHAR(255),
            phone VARCHAR(20),
            bio TEXT,
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {
    error_log("Create coaches table error: " . $e->getMessage());
}

// ============================================================
// جلب بيانات المدرب
// ============================================================
$coach = null;
$isNewCoach = false;

try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.email, u.full_name 
        FROM coaches c
        JOIN users u ON c.user_id = u.id
        WHERE c.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $coach = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$coach) {
        $isNewCoach = true;
        $coach = [
            'id' => null,
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => '',
            'specialization' => '',
            'coaching_license' => '',
            'club' => '',
            'city' => '',
            'wilaya' => '',
            'experience_years' => 0,
            'profile_image' => null,
            'phone' => '',
            'bio' => '',
            'email' => $userEmail,
            'full_name' => $userName,
            'is_active' => 1
        ];
    } else {
        // Ensure all fields exist
        foreach (['specialization', 'coaching_license', 'club', 'city', 'wilaya', 'phone', 'bio'] as $field) {
            if (!isset($coach[$field])) $coach[$field] = '';
        }
        if (!isset($coach['experience_years'])) $coach['experience_years'] = 0;
        if (!isset($coach['is_active'])) $coach['is_active'] = 1;
    }
} catch (PDOException $e) {
    error_log("Fetch coach error: " . $e->getMessage());
    $isNewCoach = true;
    $coach = [
        'id' => null,
        'user_id' => $userId,
        'first_name' => $userName,
        'last_name' => '',
        'specialization' => '',
        'coaching_license' => '',
        'club' => '',
        'city' => '',
        'wilaya' => '',
        'experience_years' => 0,
        'profile_image' => null,
        'phone' => '',
        'bio' => '',
        'email' => $userEmail,
        'full_name' => $userName,
        'is_active' => 1
    ];
}

// ============================================================
// معالجة تحديث الملف الشخصي
// ============================================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = trim(htmlspecialchars($_POST['first_name'] ?? ''));
    $lastName = trim(htmlspecialchars($_POST['last_name'] ?? ''));
    $specialization = trim(htmlspecialchars($_POST['specialization'] ?? ''));
    $coachingLicense = trim(htmlspecialchars($_POST['coaching_license'] ?? ''));
    $club = trim(htmlspecialchars($_POST['club'] ?? ''));
    $city = trim(htmlspecialchars($_POST['city'] ?? ''));
    $wilaya = trim(htmlspecialchars($_POST['wilaya'] ?? ''));
    $experienceYears = max(0, min(50, (int)($_POST['experience_years'] ?? 0)));
    $phone = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $bio = trim(htmlspecialchars($_POST['bio'] ?? ''));
    
    // Validate phone number if provided (allow digits, spaces, +, -)
    if (!empty($phone) && !preg_match('/^[\+\d\s\-\(\)]{7,20}$/', $phone)) {
        $message = '❌ رقم الهاتف غير صحيح';
        $messageType = 'danger';
    } elseif (empty($firstName) || empty($lastName)) {
        $message = '❌ الرجاء إدخال الاسم الأول واسم العائلة';
        $messageType = 'danger';
    } else {
        try {
            if ($isNewCoach || !$coach['id']) {
                $stmt = $pdo->prepare("
                    INSERT INTO coaches (
                        user_id, first_name, last_name, specialization, coaching_license,
                        club, city, wilaya, experience_years, phone, bio
                    ) VALUES (
                        :user_id, :first_name, :last_name, :specialization, :coaching_license,
                        :club, :city, :wilaya, :experience_years, :phone, :bio
                    )
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'specialization' => $specialization,
                    'coaching_license' => $coachingLicense,
                    'club' => $club,
                    'city' => $city,
                    'wilaya' => $wilaya,
                    'experience_years' => $experienceYears,
                    'phone' => $phone,
                    'bio' => $bio
                ]);
                $coach['id'] = (int)$pdo->lastInsertId();
                $isNewCoach = false;
            } else {
                $stmt = $pdo->prepare("
                    UPDATE coaches SET 
                        first_name = :first_name,
                        last_name = :last_name,
                        specialization = :specialization,
                        coaching_license = :coaching_license,
                        club = :club,
                        city = :city,
                        wilaya = :wilaya,
                        experience_years = :experience_years,
                        phone = :phone,
                        bio = :bio
                    WHERE user_id = :user_id
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'specialization' => $specialization,
                    'coaching_license' => $coachingLicense,
                    'club' => $club,
                    'city' => $city,
                    'wilaya' => $wilaya,
                    'experience_years' => $experienceYears,
                    'phone' => $phone,
                    'bio' => $bio
                ]);
            }
            
            // Update session name
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            
            // Update coach array
            $coach['first_name'] = $firstName;
            $coach['last_name'] = $lastName;
            $coach['specialization'] = $specialization;
            $coach['coaching_license'] = $coachingLicense;
            $coach['club'] = $club;
            $coach['city'] = $city;
            $coach['wilaya'] = $wilaya;
            $coach['experience_years'] = $experienceYears;
            $coach['phone'] = $phone;
            $coach['bio'] = $bio;
            $coach['full_name'] = $firstName . ' ' . $lastName;
            
            $message = '✅ تم تحديث الملف الشخصي بنجاح';
            $messageType = 'success';
            
            // Redirect to prevent form resubmission
            header("Location: profile.php?updated=1");
            exit();
            
        } catch (PDOException $e) {
            error_log("Update profile error: " . $e->getMessage());
            $message = '❌ حدث خطأ في تحديث الملف الشخصي';
            $messageType = 'danger';
        }
    }
}

// Check for success message from redirect
if (isset($_GET['updated'])) {
    $message = '✅ تم تحديث الملف الشخصي بنجاح';
    $messageType = 'success';
}

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return $timestamp ? date('d M Y', $timestamp) : '-';
}

// حساب عدد الفرق المدربة
$teamsCount = 0;
try {
    if (!empty($coach['id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teams WHERE coach_id = :coach_id");
        $stmt->execute(['coach_id' => $coach['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $teamsCount = $result ? (int)$result['count'] : 0;
    }
} catch (PDOException $e) {
    error_log("Teams count error: " . $e->getMessage());
    $teamsCount = 0;
}

// حساب عدد اللاعبين
$playersCount = 0;
try {
    if (!empty($coach['id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM players WHERE coach_id = :coach_id");
        $stmt->execute(['coach_id' => $coach['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $playersCount = $result ? (int)$result['count'] : 0;
    }
} catch (PDOException $e) {
    error_log("Players count error: " . $e->getMessage());
    $playersCount = 0;
}

// حساب عدد خطط التدريب
$plansCount = 0;
try {
    if (!empty($coach['id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM training_plans WHERE coach_id = :coach_id");
        $stmt->execute(['coach_id' => $coach['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $plansCount = $result ? (int)$result['count'] : 0;
    }
} catch (PDOException $e) {
    error_log("Plans count error: " . $e->getMessage());
    $plansCount = 0;
}

// Get first letter for avatar
$firstLetter = !empty($coach['first_name']) ? mb_substr($coach['first_name'], 0, 1) : '👤';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي للمدرب | FitArabia</title>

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
        .avatar-section .role { color: #94a3b8; font-size: 0.9rem; }
        .avatar-section .email { color: #64748b; font-size: 0.85rem; margin-top: 4px; }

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
        <a href="players.php" class="nav-item">
            <i class="fas fa-users"></i> اللاعبين
        </a>
        <a href="teams.php" class="nav-item">
            <i class="fas fa-users-cog"></i> الفرق
        </a>
        <a href="training-plans.php" class="nav-item">
            <i class="fas fa-clipboard-list"></i> خطط التدريب
        </a>
        <a href="matches.php" class="nav-item">
            <i class="fas fa-futbol"></i> المباريات
        </a>
        <a href="statistics.php" class="nav-item">
            <i class="fas fa-chart-bar"></i> الإحصائيات
        </a>
        <a href="profile.php" class="nav-item active">
            <i class="fas fa-user"></i> الملف الشخصي
        </a>
        <a href="ai-assistant.php" class="nav-item">
            <i class="fas fa-robot"></i> المساعد الذكي
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i> الإعدادات
        </a>

        <div class="user-profile">
            <div class="avatar">👤</div>
            <div class="info">
                <p class="name"><?= htmlspecialchars($coach['first_name'] ?? $userName) ?></p>
                <p class="role">مدرب</p>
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
                <span class="role-badge">👨‍🏫 مدرب</span>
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

            <!-- Profile Card -->
            <div class="profile-card">
                <div class="avatar-section">
                    <div class="avatar-circle">
                        <?= htmlspecialchars($firstLetter) ?>
                    </div>
                    <div class="name"><?= htmlspecialchars($coach['first_name'] ?? '') . ' ' . htmlspecialchars($coach['last_name'] ?? '') ?></div>
                    <div class="role">مدرب <?= !empty($coach['specialization']) ? htmlspecialchars($coach['specialization']) : '' ?></div>
                    <div class="email"><?= htmlspecialchars($coach['email'] ?? '') ?></div>
                </div>

                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="number"><?= (int)$teamsCount ?></div>
                        <div class="label">🏆 فرق</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?= (int)$playersCount ?></div>
                        <div class="label">👥 لاعبين</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?= (int)$plansCount ?></div>
                        <div class="label">📋 خطط تدريب</div>
                    </div>
                </div>
            </div>

            <!-- Information Card -->
            <div class="profile-card">
                <div class="card-title">
                    <i class="fas fa-info-circle"></i> المعلومات الشخصية
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-user"></i> الاسم الكامل</span>
                    <span class="value"><?= htmlspecialchars($coach['first_name'] ?? '') . ' ' . htmlspecialchars($coach['last_name'] ?? '') ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-envelope"></i> البريد الإلكتروني</span>
                    <span class="value"><?= htmlspecialchars($coach['email'] ?? '') ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-phone"></i> رقم الهاتف</span>
                    <span class="value"><?= !empty($coach['phone']) ? htmlspecialchars($coach['phone']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-tag"></i> التخصص</span>
                    <span class="value"><?= !empty($coach['specialization']) ? htmlspecialchars($coach['specialization']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-certificate"></i> رخصة التدريب</span>
                    <span class="value"><?= !empty($coach['coaching_license']) ? htmlspecialchars($coach['coaching_license']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-building"></i> النادي</span>
                    <span class="value"><?= !empty($coach['club']) ? htmlspecialchars($coach['club']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-map-marker-alt"></i> المدينة</span>
                    <span class="value"><?= !empty($coach['city']) ? htmlspecialchars($coach['city']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-map"></i> الولاية</span>
                    <span class="value"><?= !empty($coach['wilaya']) ? htmlspecialchars($coach['wilaya']) : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <div class="info-row">
                    <span class="label"><i class="fas fa-clock"></i> سنوات الخبرة</span>
                    <span class="value"><?= (int)$coach['experience_years'] > 0 ? (int)$coach['experience_years'] . ' سنة' : '<span class="empty">غير مضاف</span>' ?></span>
                </div>

                <?php if (!empty($coach['bio'])): ?>
                <div class="info-row" style="flex-direction:column; align-items:stretch; gap:6px;">
                    <span class="label"><i class="fas fa-align-left"></i> السيرة الذاتية</span>
                    <span class="value" style="white-space:pre-wrap; line-height:1.7;"><?= nl2br(htmlspecialchars($coach['bio'])) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Edit Button -->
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
                               value="<?= htmlspecialchars($coach['first_name'] ?? '') ?>" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" 
                               value="<?= htmlspecialchars($coach['last_name'] ?? '') ?>" required maxlength="50">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="tel" name="phone" class="form-control" 
                           value="<?= htmlspecialchars($coach['phone'] ?? '') ?>" 
                           placeholder="مثال: 0555123456" maxlength="20">
                </div>

                <div class="mb-3">
                    <label class="form-label">التخصص</label>
                    <input type="text" name="specialization" class="form-control" 
                           value="<?= htmlspecialchars($coach['specialization'] ?? '') ?>" 
                           placeholder="مثال: كرة القدم" maxlength="100">
                </div>

                <div class="mb-3">
                    <label class="form-label">رخصة التدريب</label>
                    <input type="text" name="coaching_license" class="form-control" 
                           value="<?= htmlspecialchars($coach['coaching_license'] ?? '') ?>" 
                           placeholder="مثال: CAF A" maxlength="50">
                </div>

                <div class="mb-3">
                    <label class="form-label">النادي</label>
                    <input type="text" name="club" class="form-control" 
                           value="<?= htmlspecialchars($coach['club'] ?? '') ?>" 
                           placeholder="مثال: شبيبة عنابة" maxlength="100">
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المدينة</label>
                        <input type="text" name="city" class="form-control" 
                               value="<?= htmlspecialchars($coach['city'] ?? '') ?>" 
                               placeholder="مثال: عنابة" maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الولاية</label>
                        <input type="text" name="wilaya" class="form-control" 
                               value="<?= htmlspecialchars($coach['wilaya'] ?? '') ?>" 
                               placeholder="مثال: عنابة" maxlength="50">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">سنوات الخبرة</label>
                    <input type="number" name="experience_years" class="form-control" 
                           value="<?= (int)($coach['experience_years'] ?? 0) ?>" 
                           min="0" max="50" placeholder="0">
                </div>

                <div class="mb-3">
                    <label class="form-label">السيرة الذاتية</label>
                    <textarea name="bio" class="form-control" rows="4" 
                              placeholder="أدخل سيرتك الذاتية وخبراتك التدريبية..."><?= htmlspecialchars($coach['bio'] ?? '') ?></textarea>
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

        if (hamburgerBtn) {
            hamburgerBtn.addEventListener('click', toggleSidebar);
        }
        if (overlay) {
            overlay.addEventListener('click', toggleSidebar);
        }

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
            if (e.target === this) {
                closeEditModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('editModal');
                if (modal.classList.contains('open')) {
                    closeEditModal();
                }
            }
        });

        console.log('👤 FitArabia - Coach Profile');
        console.log('📊 Coach:', <?= json_encode($coach['first_name'] ?? '') ?>);
        console.log('🏆 Teams:', <?= (int)$teamsCount ?>);
        console.log('👥 Players:', <?= (int)$playersCount ?>);
        console.log('📋 Plans:', <?= (int)$plansCount ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>