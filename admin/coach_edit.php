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

$userId = (int)$_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'مدير');

// التحقق من وجود معرف المدرب
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = 'معرف المدرب غير صحيح';
    header("Location: coaches.php");
    exit();
}

$coachId = (int)$_GET['id'];

// ============================================================
// جلب بيانات المدرب والمستخدم المرتبط
// ============================================================
$coach = null;

try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.id as user_id, u.full_name, u.email, u.phone, u.gender, 
               u.birth_date, u.height, u.current_weight, u.target_weight,
               u.fitness_level, u.fitness_goal, u.is_active as user_is_active,
               u.created_at as user_created_at
        FROM coaches c
        JOIN users u ON c.user_id = u.id
        WHERE c.id = :id
    ");
    $stmt->execute(['id' => $coachId]);
    $coach = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Fetch coach error: " . $e->getMessage());
    $_SESSION['error_message'] = 'حدث خطأ في جلب بيانات المدرب';
    header("Location: coaches.php");
    exit();
}

if (!$coach) {
    $_SESSION['error_message'] = 'المدرب غير موجود';
    header("Location: coaches.php");
    exit();
}

// ============================================================
// معالجة تحديث البيانات
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // معلومات المستخدم
    $full_name = trim(htmlspecialchars($_POST['full_name'] ?? ''));
    $email = trim(htmlspecialchars($_POST['email'] ?? ''));
    $phone = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $gender = in_array($_POST['gender'] ?? '', ['male', 'female']) ? $_POST['gender'] : 'male';
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $current_weight = !empty($_POST['current_weight']) ? (float)$_POST['current_weight'] : null;
    $target_weight = !empty($_POST['target_weight']) ? (float)$_POST['target_weight'] : null;
    $fitness_level = in_array($_POST['fitness_level'] ?? '', ['beginner', 'intermediate', 'advanced']) ? $_POST['fitness_level'] : 'beginner';
    $fitness_goal = in_array($_POST['fitness_goal'] ?? '', ['weight_loss', 'muscle_gain', 'fitness', 'health', 'performance']) ? $_POST['fitness_goal'] : 'fitness';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // معلومات المدرب
    $first_name = trim(htmlspecialchars($_POST['first_name'] ?? ''));
    $last_name = trim(htmlspecialchars($_POST['last_name'] ?? ''));
    $specialization = trim(htmlspecialchars($_POST['specialization'] ?? ''));
    $coaching_license = trim(htmlspecialchars($_POST['coaching_license'] ?? ''));
    $club = trim(htmlspecialchars($_POST['club'] ?? ''));
    $city = trim(htmlspecialchars($_POST['city'] ?? ''));
    $wilaya = trim(htmlspecialchars($_POST['wilaya'] ?? ''));
    $experience_years = max(0, min(50, (int)($_POST['experience_years'] ?? 0)));
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : 0;
    $total_sessions = isset($_POST['total_sessions']) ? (int)$_POST['total_sessions'] : 0;

    // التحقق من صحة البيانات - معلومات المستخدم
    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    } elseif (strlen($full_name) < 3) {
        $errors[] = 'الاسم الكامل يجب أن يكون 3 أحرف على الأقل';
    }

    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    if (!empty($phone) && !preg_match('/^[\+\d\s\-\(\)]{7,20}$/', $phone)) {
        $errors[] = 'رقم الهاتف غير صحيح';
    }

    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        }
        if ($password !== $confirm_password) {
            $errors[] = 'كلمة المرور غير متطابقة';
        }
    }

    // التحقق من صحة البيانات - معلومات المدرب
    if (empty($first_name)) {
        $errors[] = 'الاسم الأول مطلوب';
    }

    if (empty($last_name)) {
        $errors[] = 'الاسم الأخير مطلوب';
    }

    if (empty($specialization)) {
        $errors[] = 'التخصص مطلوب';
    }

    if ($experience_years < 0) {
        $errors[] = 'عدد سنوات الخبرة يجب أن يكون أكبر من أو يساوي 0';
    }

    if ($rating < 0 || $rating > 5) {
        $errors[] = 'التقييم يجب أن يكون بين 0 و 5';
    }

    // التحقق من عدم تكرار البريد الإلكتروني (باستثناء المستخدم الحالي)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :user_id");
            $stmt->execute(['email' => $email, 'user_id' => $coach['user_id']]);
            if ($stmt->fetch()) {
                $errors[] = 'البريد الإلكتروني مستخدم من قبل';
            }
        } catch (PDOException $e) {
            error_log("Check email error: " . $e->getMessage());
            $errors[] = 'حدث خطأ في التحقق من البريد الإلكتروني';
        }
    }

    // إذا لم توجد أخطاء، قم بتحديث البيانات
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // 1. تحديث المستخدم
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name, email = :email, phone = :phone, gender = :gender, 
                        birth_date = :birth_date, height = :height, current_weight = :current_weight, 
                        target_weight = :target_weight, fitness_level = :fitness_level, fitness_goal = :fitness_goal,
                        is_active = :is_active, password = :password
                    WHERE id = :user_id
                ");
                $stmt->execute([
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'birth_date' => $birth_date,
                    'height' => $height,
                    'current_weight' => $current_weight,
                    'target_weight' => $target_weight,
                    'fitness_level' => $fitness_level,
                    'fitness_goal' => $fitness_goal,
                    'is_active' => $is_active,
                    'password' => $hashed_password,
                    'user_id' => $coach['user_id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name, email = :email, phone = :phone, gender = :gender, 
                        birth_date = :birth_date, height = :height, current_weight = :current_weight, 
                        target_weight = :target_weight, fitness_level = :fitness_level, fitness_goal = :fitness_goal,
                        is_active = :is_active
                    WHERE id = :user_id
                ");
                $stmt->execute([
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'birth_date' => $birth_date,
                    'height' => $height,
                    'current_weight' => $current_weight,
                    'target_weight' => $target_weight,
                    'fitness_level' => $fitness_level,
                    'fitness_goal' => $fitness_goal,
                    'is_active' => $is_active,
                    'user_id' => $coach['user_id']
                ]);
            }

            // 2. تحديث المدرب
            $stmt = $pdo->prepare("
                UPDATE coaches 
                SET first_name = :first_name, last_name = :last_name, 
                    specialization = :specialization, coaching_license = :coaching_license,
                    club = :club, city = :city, wilaya = :wilaya, 
                    experience_years = :experience_years, 
                    is_active = :is_active, is_available = :is_available,
                    rating = :rating, total_sessions = :total_sessions
                WHERE id = :id
            ");
            
            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'specialization' => $specialization,
                'coaching_license' => $coaching_license,
                'club' => $club,
                'city' => $city,
                'wilaya' => $wilaya,
                'experience_years' => $experience_years,
                'is_active' => $is_active,
                'is_available' => $is_available,
                'rating' => $rating,
                'total_sessions' => $total_sessions,
                'id' => $coachId
            ]);

            $pdo->commit();
            $success = true;
            
            // تسجيل النشاط
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO activities (user_id, action, type, description) 
                    VALUES (:user_id, 'تحديث بيانات مدرب', 'update', :description)
                ");
                $stmt->execute([
                    'user_id' => $userId,
                    'description' => 'تم تحديث بيانات المدرب: ' . $full_name
                ]);
            } catch (PDOException $e) {
                error_log("Log activity error: " . $e->getMessage());
            }

            // إعادة جلب البيانات المحدثة
            $stmt = $pdo->prepare("
                SELECT c.*, u.id as user_id, u.full_name, u.email, u.phone, u.gender, 
                       u.birth_date, u.height, u.current_weight, u.target_weight,
                       u.fitness_level, u.fitness_goal, u.is_active as user_is_active,
                       u.created_at as user_created_at
                FROM coaches c
                JOIN users u ON c.user_id = u.id
                WHERE c.id = :id
            ");
            $stmt->execute(['id' => $coachId]);
            $coach = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Update coach error: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء تحديث البيانات';
        }
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getWilayaOptions() {
    $wilayas = [
        'أدرار', 'الشلف', 'الأغواط', 'أم البواقي', 'باتنة', 'بجاية', 'بسكرة',
        'بشار', 'البليدة', 'البويرة', 'تمنراست', 'تبسة', 'تلمسان', 'تيارت',
        'تيزي وزو', 'الجزائر', 'الجلفة', 'جيجل', 'سطيف', 'سعيدة', 'سكيكدة',
        'سيدي بلعباس', 'عنابة', 'قالمة', 'قسنطينة', 'المدية', 'عمر البواقي',
        'وهران', 'الوادي', 'إليزي', 'برج بوعريريج', 'بومرداس', 'الطارف',
        'تندوف', 'تيسمسيلت', 'الوادي', 'خنشلة', 'سوق أهراس', 'تيبازة',
        'ميلة', 'عين الدفلى', 'النعامة', 'عين تيموشنت', 'غرداية', 'غليزان'
    ];
    return $wilayas;
}

function formatDate($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return $timestamp ? date('d M Y, h:i A', $timestamp) : '-';
}

function getFitnessLevelLabel($level) {
    $labels = [
        'beginner' => 'مبتدئ',
        'intermediate' => 'متوسط',
        'advanced' => 'متقدم'
    ];
    return $labels[$level] ?? $level;
}

function getFitnessGoalLabel($goal) {
    $labels = [
        'weight_loss' => 'فقدان الوزن',
        'muscle_gain' => 'بناء العضلات',
        'fitness' => 'اللياقة العامة',
        'health' => 'الصحة',
        'performance' => 'الأداء الرياضي'
    ];
    return $labels[$goal] ?? $goal;
}

function getGenderLabel($gender) {
    return $gender === 'male' ? 'ذكر' : 'أنثى';
}

function getSpecializationOptions() {
    return [
        'كرة القدم' => 'كرة القدم',
        'كرة السلة' => 'كرة السلة',
        'كرة الطائرة' => 'كرة الطائرة',
        'السباحة' => 'السباحة',
        'ألعاب القوى' => 'ألعاب القوى',
        'الجمباز' => 'الجمباز',
        'الفنون القتالية' => 'الفنون القتالية',
        'اللياقة البدنية' => 'اللياقة البدنية',
        'التدريب الرياضي' => 'التدريب الرياضي'
    ];
}

// Check for success message from redirect
if (isset($_GET['updated'])) {
    $success = true;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل بيانات المدرب | FitArabia</title>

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

        .main-content {
            margin-right: 260px;
            padding: 30px 35px;
            min-height: 100vh;
            background: #0f172a;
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

        .form-container {
            background: #1a2332;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 16px;
            color: #f1f5f9;
            font-family: 'Tajawal', sans-serif;
            transition: 0.2s;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45, 143, 71, 0.1);
            color: #f1f5f9;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-label {
            color: #94a3b8;
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        .form-select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 16px;
            color: #f1f5f9;
            font-family: 'Tajawal', sans-serif;
        }

        .form-select:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45, 143, 71, 0.1);
        }

        .form-select option {
            background: #1a2332;
            color: #f1f5f9;
        }

        .form-check-input {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #2d8f47;
            border-color: #2d8f47;
        }

        .form-check-label {
            color: #e2e8f0;
            cursor: pointer;
        }

        .btn-save {
            background: linear-gradient(145deg, #1a8f3a, #2d8f47);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(45, 143, 71, 0.25);
            color: white;
        }

        .btn-cancel {
            background: rgba(255, 255, 255, 0.05);
            color: #94a3b8;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 10px 30px;
            border-radius: 12px;
            font-weight: 500;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
            text-decoration: none;
            display: inline-block;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #f1f5f9;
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

        .form-section-title {
            color: #f1f5f9;
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .form-section-title i {
            color: #4caf50;
            margin-left: 8px;
        }

        .user-info-box {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 20px;
        }

        .user-info-box .info-item {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 0.85rem;
        }

        .user-info-box .info-item .label {
            color: #64748b;
        }

        .user-info-box .info-item .value {
            color: #e2e8f0;
        }

        .text-muted {
            color: #64748b !important;
            font-size: 0.75rem;
        }

        .coach-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 12px;
        }

        .coach-stats .stat-item {
            text-align: center;
            padding: 12px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
        }

        .coach-stats .stat-item .number {
            font-size: 1.4rem;
            font-weight: 900;
            color: #f1f5f9;
        }

        .coach-stats .stat-item .label {
            font-size: 0.7rem;
            color: #94a3b8;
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
            .header .page-title h2 { font-size: 1.4rem; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 16px; }
            .form-container { padding: 20px; }
            .header { flex-wrap: wrap; }
            .header .header-actions { width: 100%; justify-content: flex-start; }
            .btn-save, .btn-cancel { width: 100%; text-align: center; margin-top: 8px; }
            .d-flex.gap-2 { flex-direction: column; }
            .coach-stats { grid-template-columns: repeat(2, 1fr); }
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

        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="users.php" class="nav-item">
            <i class="fas fa-users"></i> المستخدمين
        </a>
        <a href="coaches.php" class="nav-item active">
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

    <div class="main-content">

        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>تعديل بيانات المدرب</h2>
                    <p>تعديل بيانات المدرب <?= htmlspecialchars($coach['full_name']) ?></p>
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
        <?php if ($success): ?>
            <div class="alert-custom success">
                <i class="fas fa-check-circle me-2"></i> تم تحديث بيانات المدرب بنجاح
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php foreach ($errors as $error): ?>
                    <div>• <?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- ===== USER INFO ===== -->
        <div class="user-info-box">
            <div class="row">
                <div class="col-md-4">
                    <div class="info-item">
                        <span class="label">المعرف:</span>
                        <span class="value">#<?= (int)$coach['id'] ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-item">
                        <span class="label">تاريخ التسجيل:</span>
                        <span class="value"><?= formatDate($coach['user_created_at']) ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-item">
                        <span class="label">آخر تحديث:</span>
                        <span class="value"><?= formatDate($coach['updated_at'] ?? null) ?></span>
                    </div>
                </div>
            </div>
            <div class="coach-stats">
                <div class="stat-item">
                    <div class="number"><?= (int)($coach['total_sessions'] ?? 0) ?></div>
                    <div class="label">📋 جلسات</div>
                </div>
                <div class="stat-item">
                    <div class="number"><?= number_format($coach['rating'] ?? 0, 1) ?></div>
                    <div class="label">⭐ التقييم</div>
                </div>
                <div class="stat-item">
                    <div class="number"><?= $coach['is_available'] ? '✅' : '❌' ?></div>
                    <div class="label">متاح</div>
                </div>
            </div>
        </div>

        <div class="form-container">
            <form method="POST" action="" id="editForm">

                <!-- المعلومات الشخصية للمستخدم -->
                <div class="form-section-title">
                    <i class="fas fa-user"></i> المعلومات الشخصية
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($coach['full_name']) ?>" 
                               placeholder="أدخل الاسم الكامل" required maxlength="100">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?= htmlspecialchars($coach['email']) ?>" 
                               placeholder="example@email.com" required maxlength="100">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone" class="form-label">رقم الهاتف</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?= htmlspecialchars($coach['phone'] ?? '') ?>" 
                               placeholder="05xxxxxxxx" maxlength="20">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="gender" class="form-label">الجنس</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="male" <?= ($coach['gender'] ?? 'male') === 'male' ? 'selected' : '' ?>>ذكر</option>
                            <option value="female" <?= ($coach['gender'] ?? 'male') === 'female' ? 'selected' : '' ?>>أنثى</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="birth_date" class="form-label">تاريخ الميلاد</label>
                        <input type="date" class="form-control" id="birth_date" name="birth_date" 
                               value="<?= htmlspecialchars($coach['birth_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="height" class="form-label">الطول (سم)</label>
                        <input type="number" class="form-control" id="height" name="height" 
                               value="<?= htmlspecialchars($coach['height'] ?? '') ?>" 
                               placeholder="مثال: 175" step="0.01" min="50" max="300">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="current_weight" class="form-label">الوزن الحالي (كغ)</label>
                        <input type="number" class="form-control" id="current_weight" name="current_weight" 
                               value="<?= htmlspecialchars($coach['current_weight'] ?? '') ?>" 
                               placeholder="مثال: 70" step="0.01" min="20" max="500">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="target_weight" class="form-label">الوزن المستهدف (كغ)</label>
                        <input type="number" class="form-control" id="target_weight" name="target_weight" 
                               value="<?= htmlspecialchars($coach['target_weight'] ?? '') ?>" 
                               placeholder="مثال: 65" step="0.01" min="20" max="500">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="fitness_level" class="form-label">مستوى اللياقة</label>
                        <select class="form-select" id="fitness_level" name="fitness_level">
                            <option value="beginner" <?= ($coach['fitness_level'] ?? 'beginner') === 'beginner' ? 'selected' : '' ?>>مبتدئ</option>
                            <option value="intermediate" <?= ($coach['fitness_level'] ?? 'beginner') === 'intermediate' ? 'selected' : '' ?>>متوسط</option>
                            <option value="advanced" <?= ($coach['fitness_level'] ?? 'beginner') === 'advanced' ? 'selected' : '' ?>>متقدم</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="fitness_goal" class="form-label">الهدف الرياضي</label>
                        <select class="form-select" id="fitness_goal" name="fitness_goal">
                            <option value="weight_loss" <?= ($coach['fitness_goal'] ?? 'fitness') === 'weight_loss' ? 'selected' : '' ?>>فقدان الوزن</option>
                            <option value="muscle_gain" <?= ($coach['fitness_goal'] ?? 'fitness') === 'muscle_gain' ? 'selected' : '' ?>>بناء العضلات</option>
                            <option value="fitness" <?= ($coach['fitness_goal'] ?? 'fitness') === 'fitness' ? 'selected' : '' ?>>اللياقة العامة</option>
                            <option value="health" <?= ($coach['fitness_goal'] ?? 'fitness') === 'health' ? 'selected' : '' ?>>الصحة</option>
                            <option value="performance" <?= ($coach['fitness_goal'] ?? 'fitness') === 'performance' ? 'selected' : '' ?>>الأداء الرياضي</option>
                        </select>
                    </div>
                </div>

                <!-- معلومات المدرب -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-users-cog"></i> معلومات المدرب
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?= htmlspecialchars($coach['first_name'] ?? '') ?>" 
                               placeholder="مثال: أحمد" required maxlength="50">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">الاسم الأخير <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?= htmlspecialchars($coach['last_name'] ?? '') ?>" 
                               placeholder="مثال: محمد" required maxlength="50">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="specialization" class="form-label">التخصص <span class="text-danger">*</span></label>
                        <select class="form-select" id="specialization" name="specialization" required>
                            <option value="">اختر التخصص</option>
                            <?php foreach (getSpecializationOptions() as $key => $value): ?>
                                <option value="<?= htmlspecialchars($value) ?>" 
                                    <?= ($coach['specialization'] ?? '') === $value ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($value) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="coaching_license" class="form-label">رخصة التدريب</label>
                        <input type="text" class="form-control" id="coaching_license" name="coaching_license" 
                               value="<?= htmlspecialchars($coach['coaching_license'] ?? '') ?>" 
                               placeholder="مثال: CAF A" maxlength="50">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="club" class="form-label">النادي</label>
                        <input type="text" class="form-control" id="club" name="club" 
                               value="<?= htmlspecialchars($coach['club'] ?? '') ?>" 
                               placeholder="مثال: شبيبة عنابة" maxlength="100">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="experience_years" class="form-label">سنوات الخبرة</label>
                        <input type="number" class="form-control" id="experience_years" name="experience_years" 
                               value="<?= (int)($coach['experience_years'] ?? 0) ?>" 
                               min="0" max="50">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="city" class="form-label">المدينة</label>
                        <input type="text" class="form-control" id="city" name="city" 
                               value="<?= htmlspecialchars($coach['city'] ?? '') ?>" 
                               placeholder="مثال: عنابة" maxlength="50">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="wilaya" class="form-label">الولاية</label>
                        <select class="form-select" id="wilaya" name="wilaya">
                            <option value="">اختر الولاية</option>
                            <?php foreach (getWilayaOptions() as $wilaya): ?>
                                <option value="<?= htmlspecialchars($wilaya) ?>" 
                                    <?= ($coach['wilaya'] ?? '') === $wilaya ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($wilaya) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="rating" class="form-label">التقييم (0-5)</label>
                        <input type="number" class="form-control" id="rating" name="rating" 
                               value="<?= number_format($coach['rating'] ?? 0, 1) ?>" 
                               min="0" max="5" step="0.1">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="total_sessions" class="form-label">عدد الجلسات</label>
                        <input type="number" class="form-control" id="total_sessions" name="total_sessions" 
                               value="<?= (int)($coach['total_sessions'] ?? 0) ?>" 
                               min="0">
                    </div>
                </div>

                <!-- كلمة المرور -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-lock"></i> كلمة المرور
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">كلمة المرور الجديدة</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="اترك فارغاً إذا لم ترغب في التغيير" minlength="6">
                        <small class="text-muted">يجب أن تكون 6 أحرف على الأقل</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="أعد كتابة كلمة المرور">
                    </div>
                </div>

                <!-- الحالة -->
                <div class="form-section-title mt-3">
                    <i class="fas fa-toggle-on"></i> الحالة
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                   <?= ($coach['user_is_active'] ?? 1) == 1 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">
                                <i class="fas fa-check-circle text-success"></i> حساب نشط
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="is_available" name="is_available" 
                                   <?= ($coach['is_available'] ?? 1) == 1 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_available">
                                <i class="fas fa-user-check text-info"></i> متاح للتدريب
                            </label>
                        </div>
                    </div>
                </div>

                <!-- الأزرار -->
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> حفظ التغييرات
                    </button>
                    <a href="coaches.php" class="btn-cancel">
                        <i class="fas fa-times"></i> إلغاء
                    </a>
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
        // FORM SUBMIT - SHOW LOADING
        // ============================================================
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn-save');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> جاري الحفظ...';
            btn.disabled = true;
        });

        // ============================================================
        // PASSWORD CONFIRMATION
        // ============================================================
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            
            if (confirm.length > 0 && password !== confirm) {
                this.style.borderColor = '#ef4444';
                this.setCustomValidity('كلمة المرور غير متطابقة');
            } else {
                this.style.borderColor = '';
                this.setCustomValidity('');
            }
        });

        document.getElementById('password').addEventListener('input', function() {
            const confirm = document.getElementById('confirm_password');
            if (confirm.value.length > 0 && this.value !== confirm.value) {
                confirm.style.borderColor = '#ef4444';
                confirm.setCustomValidity('كلمة المرور غير متطابقة');
            } else {
                confirm.style.borderColor = '';
                confirm.setCustomValidity('');
            }
        });

        console.log('👨‍🏫 FitArabia - Edit Coach');
        console.log('📊 Coach ID:', <?= (int)$coachId ?>);
        console.log('👤 Coach Name:', <?= json_encode($coach['full_name']) ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>