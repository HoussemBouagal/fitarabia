<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// جلب بيانات المستخدم من قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: ../auth/login.php");
        exit();
    }
    
    // جلب إحصائيات المستخدم
    $statsStmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM user_workouts WHERE user_id = :user_id AND is_completed = 1) as total_workouts,
            (SELECT SUM(calories_burned) FROM user_workouts WHERE user_id = :user_id AND is_completed = 1) as total_calories,
            (SELECT SUM(duration_minutes) FROM user_workouts WHERE user_id = :user_id AND is_completed = 1) as total_minutes,
            (SELECT COUNT(*) FROM user_progress WHERE user_id = :user_id) as progress_records,
            (SELECT streak FROM users WHERE id = :user_id) as streak
    ");
    $statsStmt->execute(['user_id' => $userId]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'حدث خطأ في قاعدة البيانات';
}

// حساب العمر
function calculateAge($birthDate) {
    if (!$birthDate) return null;
    $today = new DateTime();
    $birth = new DateTime($birthDate);
    $age = $today->diff($birth);
    return $age->y;
}
$age = calculateAge($user['birth_date'] ?? null);

// معالجة تحديث الملف الشخصي
$updateMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? 'male';
    $birthDate = $_POST['birth_date'] ?? null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $currentWeight = !empty($_POST['current_weight']) ? (float)$_POST['current_weight'] : null;
    $targetWeight = !empty($_POST['target_weight']) ? (float)$_POST['target_weight'] : null;
    $fitnessLevel = $_POST['fitness_level'] ?? 'beginner';
    $fitnessGoal = $_POST['fitness_goal'] ?? 'fitness';
    $injuries = trim($_POST['injuries'] ?? '');
    $experience = $_POST['experience'] ?? 'beginner';
    $workoutDays = trim($_POST['workout_days'] ?? '');
    $availableEquipment = trim($_POST['available_equipment'] ?? '');
    
    try {
        $stmt = $pdo->prepare("
            UPDATE users SET 
                full_name = :full_name,
                phone = :phone,
                gender = :gender,
                birth_date = :birth_date,
                height = :height,
                current_weight = :current_weight,
                target_weight = :target_weight,
                fitness_level = :fitness_level,
                fitness_goal = :fitness_goal,
                injuries = :injuries,
                experience = :experience,
                workout_days = :workout_days,
                available_equipment = :available_equipment,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $result = $stmt->execute([
            'full_name' => $fullName,
            'phone' => $phone,
            'gender' => $gender,
            'birth_date' => $birthDate,
            'height' => $height,
            'current_weight' => $currentWeight,
            'target_weight' => $targetWeight,
            'fitness_level' => $fitnessLevel,
            'fitness_goal' => $fitnessGoal,
            'injuries' => $injuries,
            'experience' => $experience,
            'workout_days' => $workoutDays,
            'available_equipment' => $availableEquipment,
            'id' => $userId
        ]);
        
        if ($result) {
            $updateMessage = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> تم تحديث الملف الشخصي بنجاح
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
            
            // تحديث بيانات الجلسة
            $_SESSION['user_name'] = $fullName;
            
            // تحديث بيانات المستخدم في المتغير
            $user['full_name'] = $fullName;
            $user['phone'] = $phone;
            $user['gender'] = $gender;
            $user['birth_date'] = $birthDate;
            $user['height'] = $height;
            $user['current_weight'] = $currentWeight;
            $user['target_weight'] = $targetWeight;
            $user['fitness_level'] = $fitnessLevel;
            $user['fitness_goal'] = $fitnessGoal;
            $user['injuries'] = $injuries;
            $user['experience'] = $experience;
            $user['workout_days'] = $workoutDays;
            $user['available_equipment'] = $availableEquipment;
        } else {
            $updateMessage = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> حدث خطأ في تحديث البيانات
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        }
    } catch (PDOException $e) {
        $updateMessage = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> حدث خطأ في قاعدة البيانات
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}

// دالة تنسيق التاريخ
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Tajawal', sans-serif;
            background: #f0f4f9;
            color: #1e293b;
            min-height: 100vh;
            padding: 20px 0;
        }

        .container-custom {
            max-width: 520px;
            margin: 0 auto;
            padding: 0 16px;
        }

        /* Header */
        .header {
            background: #ffffff;
            border-radius: 20px;
            padding: 16px 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            border: 1px solid #eef2f6;
        }

        .header .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header .brand .icon {
            width: 42px;
            height: 42px;
            background: #2d8f47;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .header .brand h5 {
            font-weight: 800;
            font-size: 1.2rem;
            margin: 0;
            color: #0b1e2b;
        }

        .header .brand small {
            color: #64748b;
            font-size: 0.7rem;
            display: block;
            margin-top: -2px;
        }

        .header .back-btn {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 8px 14px;
            border-radius: 12px;
            background: #f1f5f9;
            transition: 0.2s;
        }

        .header .back-btn:hover {
            background: #e2e8f0;
            color: #0b1e2b;
        }

        /* Cards */
        .card-profile {
            background: #ffffff;
            border-radius: 20px;
            padding: 20px 24px;
            border: 1px solid #eef2f6;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: 0.2s;
        }

        .card-profile:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
        }

        .card-title {
            font-weight: 700;
            font-size: 1rem;
            color: #0b1e2b;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-title i {
            color: #2d8f47;
            width: 20px;
        }

        /* Avatar */
        .avatar-card {
            text-align: center;
            padding: 28px 20px;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid #eef2f6;
            border-radius: 24px;
            margin-bottom: 20px;
        }

        .avatar-circle {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #e8f5e9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 2.8rem;
            border: 3px solid #2d8f47;
        }

        .avatar-card h3 {
            font-weight: 800;
            font-size: 1.4rem;
            margin: 0;
            color: #0b1e2b;
        }

        .avatar-card .email {
            color: #64748b;
            font-size: 0.9rem;
        }

        .avatar-card .member-since {
            color: #94a3b8;
            font-size: 0.8rem;
            margin-top: 6px;
        }

        .avatar-card .role-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2d8f47;
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 6px;
        }

        /* Info Row */
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row .label {
            color: #64748b;
            font-size: 0.85rem;
        }

        .info-row .value {
            color: #0b1e2b;
            font-weight: 500;
            font-size: 0.9rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .stat-item {
            background: #f8fafc;
            border-radius: 14px;
            padding: 14px 10px;
            text-align: center;
        }

        .stat-item .number {
            font-size: 1.6rem;
            font-weight: 900;
            color: #2d8f47;
        }

        .stat-item .label {
            font-size: 0.7rem;
            color: #94a3b8;
            display: block;
            margin-top: 2px;
        }

        /* Buttons */
        .btn-edit {
            background: #2d8f47;
            border: none;
            border-radius: 60px;
            padding: 14px 24px;
            font-weight: 700;
            color: white;
            transition: 0.2s;
            width: 100%;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 16px rgba(45, 143, 71, 0.2);
            margin-bottom: 20px;
        }

        .btn-edit:hover {
            background: #1f7a3a;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(45, 143, 71, 0.25);
        }

        .btn-logout {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 14px;
            padding: 14px;
            font-weight: 600;
            color: #dc2626;
            transition: 0.2s;
            width: 100%;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-logout:hover {
            background: #fee2e2;
            border-color: #fca5a5;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: #ffffff;
            border-radius: 24px;
            padding: 28px 24px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-handle {
            width: 40px;
            height: 4px;
            background: #e2e8f0;
            border-radius: 4px;
            margin: 0 auto 16px;
        }

        .modal-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0b1e2b;
            text-align: center;
            margin-bottom: 20px;
        }

        .modal-box .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #475569;
            margin-bottom: 4px;
        }

        .modal-box .form-control,
        .modal-box .form-select {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 10px 14px;
            font-size: 0.9rem;
        }

        .modal-box .form-control:focus,
        .modal-box .form-select:focus {
            border-color: #2d8f47;
            box-shadow: 0 0 0 3px rgba(45, 143, 71, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .modal-actions .btn-save {
            flex: 1;
            background: #2d8f47;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            color: white;
        }

        .modal-actions .btn-save:hover {
            background: #1f7a3a;
        }

        .modal-actions .btn-cancel {
            flex: 1;
            background: #f1f5f9;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: #475569;
        }

        .modal-actions .btn-cancel:hover {
            background: #e2e8f0;
        }

        /* Logout Modal */
        .logout-modal .modal-box {
            max-width: 380px;
            text-align: center;
        }

        .logout-modal .modal-actions {
            justify-content: center;
        }

        .logout-modal .modal-actions .btn-yes {
            flex: 1;
            background: #dc2626;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            text-align: center;
        }

        .logout-modal .modal-actions .btn-yes:hover {
            background: #b91c1c;
        }

        .logout-modal .modal-actions .btn-no {
            flex: 1;
            background: #f1f5f9;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: #475569;
        }

        .logout-modal .modal-actions .btn-no:hover {
            background: #e2e8f0;
        }

        .logout-icon {
            font-size: 3rem;
            margin-bottom: 12px;
            display: block;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .container-custom {
                padding: 0 12px;
            }

            .card-profile {
                padding: 16px;
            }

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 6px;
            }

            .stat-item .number {
                font-size: 1.3rem;
            }

            .avatar-circle {
                width: 72px;
                height: 72px;
                font-size: 2.2rem;
            }

            .header .brand h5 {
                font-size: 1rem;
            }

            .modal-box {
                padding: 20px 16px;
            }
        }
    </style>
</head>

<body>

    <div class="container-custom">

        <!-- Header -->
        <div class="header">
            <div class="brand">
                <div class="icon">💪</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>الملف الشخصي</small>
                </div>
            </div>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> رجوع
            </a>
        </div>

        <!-- Alert Message -->
        <?= $updateMessage ?>

        <!-- Avatar Card -->
        <div class="avatar-card">
            <div class="avatar-circle">
                <?= ($user['gender'] ?? 'male') === 'female' ? '👩' : '👨' ?>
            </div>
            <h3><?= htmlspecialchars($user['full_name'] ?? 'مستخدم') ?></h3>
            <div class="email"><?= htmlspecialchars($user['email'] ?? '') ?></div>
            <span class="role-badge">
                <?php
                $roleLabels = [
                    'user' => 'مستخدم',
                    'teacher' => 'أستاذ رياضة',
                    'coach' => 'مدرب رياضي',
                    'admin' => 'مدير'
                ];
                echo $roleLabels[$user['role'] ?? 'user'] ?? 'مستخدم';
                ?>
            </span>
            <div class="member-since">
                <i class="far fa-calendar-alt"></i> عضو منذ <?= formatDate($user['created_at'] ?? '') ?>
            </div>
        </div>

        <!-- Edit Button -->
        <button class="btn-edit" onclick="openEditModal()">
            <i class="fas fa-edit"></i> تعديل الملف الشخصي
        </button>

        <!-- Personal Info -->
        <div class="card-profile">
            <div class="card-title">
                <i class="fas fa-user"></i> المعلومات الشخصية
            </div>
            <div class="info-row">
                <span class="label">الاسم الكامل</span>
                <span class="value"><?= htmlspecialchars($user['full_name'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="label">البريد الإلكتروني</span>
                <span class="value"><?= htmlspecialchars($user['email'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="label">رقم الهاتف</span>
                <span class="value"><?= htmlspecialchars($user['phone'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="label">الجنس</span>
                <span class="value"><?= ($user['gender'] ?? 'male') === 'male' ? 'ذكر' : 'أنثى' ?></span>
            </div>
            <div class="info-row">
                <span class="label">تاريخ الميلاد</span>
                <span class="value"><?= $user['birth_date'] ? formatDate($user['birth_date']) . ' (' . $age . ' سنة)' : '-' ?></span>
            </div>
        </div>

        <!-- Physical Info -->
        <div class="card-profile">
            <div class="card-title">
                <i class="fas fa-dumbbell"></i> المعلومات البدنية
            </div>
            <div class="info-row">
                <span class="label">الطول</span>
                <span class="value"><?= $user['height'] ? $user['height'] . ' سم' : '-' ?></span>
            </div>
            <div class="info-row">
                <span class="label">الوزن الحالي</span>
                <span class="value"><?= $user['current_weight'] ? $user['current_weight'] . ' كجم' : '-' ?></span>
            </div>
            <div class="info-row">
                <span class="label">الوزن المستهدف</span>
                <span class="value"><?= $user['target_weight'] ? $user['target_weight'] . ' كجم' : '-' ?></span>
            </div>
            <div class="info-row">
                <span class="label">مستوى اللياقة</span>
                <span class="value">
                    <?php
                    $levels = ['beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدم'];
                    echo $levels[$user['fitness_level'] ?? 'beginner'] ?? 'مبتدئ';
                    ?>
                </span>
            </div>
        </div>

        <!-- Fitness Goals -->
        <div class="card-profile">
            <div class="card-title">
                <i class="fas fa-bullseye"></i> الأهداف الرياضية
            </div>
            <div class="info-row">
                <span class="label">الهدف الرياضي</span>
                <span class="value">
                    <?php
                    $goals = [
                        'weight_loss' => 'خسارة وزن',
                        'muscle_gain' => 'بناء عضلات',
                        'fitness' => 'لياقة عامة',
                        'health' => 'تحسين الصحة',
                        'performance' => 'تحسين الأداء'
                    ];
                    echo $goals[$user['fitness_goal'] ?? 'fitness'] ?? 'لياقة عامة';
                    ?>
                </span>
            </div>
            <div class="info-row">
                <span class="label">الإصابات</span>
                <span class="value"><?= !empty($user['injuries']) ? htmlspecialchars($user['injuries']) : 'لا يوجد' ?></span>
            </div>
            <div class="info-row">
                <span class="label">الخبرة الرياضية</span>
                <span class="value">
                    <?php
                    $exp = ['beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدم'];
                    echo $exp[$user['experience'] ?? 'beginner'] ?? 'مبتدئ';
                    ?>
                </span>
            </div>
        </div>

        <!-- Preferences -->
        <div class="card-profile">
            <div class="card-title">
                <i class="fas fa-sliders-h"></i> التفضيلات
            </div>
            <div class="info-row">
                <span class="label">أيام التمرين</span>
                <span class="value"><?= !empty($user['workout_days']) ? htmlspecialchars($user['workout_days']) : '-' ?></span>
            </div>
            <div class="info-row">
                <span class="label">المعدات المتوفرة</span>
                <span class="value"><?= !empty($user['available_equipment']) ? htmlspecialchars($user['available_equipment']) : '-' ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="card-profile">
            <div class="card-title">
                <i class="fas fa-chart-simple"></i> إحصائياتك
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="number"><?= $stats['total_workouts'] ?? 0 ?></div>
                    <span class="label">تمارين</span>
                </div>
                <div class="stat-item">
                    <div class="number"><?= number_format($stats['total_calories'] ?? 0) ?></div>
                    <span class="label">سعرات</span>
                </div>
                <div class="stat-item">
                    <div class="number"><?= $stats['streak'] ?? 0 ?> 🔥</div>
                    <span class="label">أيام متتالية</span>
                </div>
            </div>
        </div>

        <!-- Logout -->
        <button class="btn-logout" onclick="openLogoutModal()">
            <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
        </button>

    </div>

    <!-- Edit Profile Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title">✏️ تعديل الملف الشخصي</div>

            <form method="POST" action="">
                <input type="hidden" name="update_profile" value="1">

                <div class="mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" name="full_name" class="form-control" 
                           value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">رقم الهاتف</label>
                    <input type="text" name="phone" class="form-control" 
                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">الجنس</label>
                    <select name="gender" class="form-select">
                        <option value="male" <?= ($user['gender'] ?? 'male') === 'male' ? 'selected' : '' ?>>ذكر</option>
                        <option value="female" <?= ($user['gender'] ?? 'male') === 'female' ? 'selected' : '' ?>>أنثى</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">تاريخ الميلاد</label>
                    <input type="date" name="birth_date" class="form-control" 
                           value="<?= $user['birth_date'] ?? '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">الطول (سم)</label>
                    <input type="number" name="height" class="form-control" step="0.1"
                           value="<?= $user['height'] ?? '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">الوزن الحالي (كجم)</label>
                    <input type="number" name="current_weight" class="form-control" step="0.1"
                           value="<?= $user['current_weight'] ?? '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">الوزن المستهدف (كجم)</label>
                    <input type="number" name="target_weight" class="form-control" step="0.1"
                           value="<?= $user['target_weight'] ?? '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">مستوى اللياقة</label>
                    <select name="fitness_level" class="form-select">
                        <option value="beginner" <?= ($user['fitness_level'] ?? 'beginner') === 'beginner' ? 'selected' : '' ?>>مبتدئ</option>
                        <option value="intermediate" <?= ($user['fitness_level'] ?? 'beginner') === 'intermediate' ? 'selected' : '' ?>>متوسط</option>
                        <option value="advanced" <?= ($user['fitness_level'] ?? 'beginner') === 'advanced' ? 'selected' : '' ?>>متقدم</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">الهدف الرياضي</label>
                    <select name="fitness_goal" class="form-select">
                        <option value="fitness" <?= ($user['fitness_goal'] ?? 'fitness') === 'fitness' ? 'selected' : '' ?>>لياقة عامة</option>
                        <option value="weight_loss" <?= ($user['fitness_goal'] ?? 'fitness') === 'weight_loss' ? 'selected' : '' ?>>خسارة وزن</option>
                        <option value="muscle_gain" <?= ($user['fitness_goal'] ?? 'fitness') === 'muscle_gain' ? 'selected' : '' ?>>بناء عضلات</option>
                        <option value="health" <?= ($user['fitness_goal'] ?? 'fitness') === 'health' ? 'selected' : '' ?>>تحسين الصحة</option>
                        <option value="performance" <?= ($user['fitness_goal'] ?? 'fitness') === 'performance' ? 'selected' : '' ?>>تحسين الأداء</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">الإصابات</label>
                    <input type="text" name="injuries" class="form-control" 
                           value="<?= htmlspecialchars($user['injuries'] ?? '') ?>" placeholder="مثال: ركبة يسرى">
                </div>

                <div class="mb-3">
                    <label class="form-label">الخبرة الرياضية</label>
                    <select name="experience" class="form-select">
                        <option value="beginner" <?= ($user['experience'] ?? 'beginner') === 'beginner' ? 'selected' : '' ?>>مبتدئ</option>
                        <option value="intermediate" <?= ($user['experience'] ?? 'beginner') === 'intermediate' ? 'selected' : '' ?>>متوسط</option>
                        <option value="advanced" <?= ($user['experience'] ?? 'beginner') === 'advanced' ? 'selected' : '' ?>>متقدم</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">أيام التمرين في الأسبوع</label>
                    <input type="text" name="workout_days" class="form-control" 
                           value="<?= htmlspecialchars($user['workout_days'] ?? '') ?>" placeholder="مثال: 5 أيام">
                </div>

                <div class="mb-3">
                    <label class="form-label">المعدات المتوفرة</label>
                    <input type="text" name="available_equipment" class="form-control" 
                           value="<?= htmlspecialchars($user['available_equipment'] ?? '') ?>" placeholder="مثال: دمبلز، بار">
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logout Modal -->
    <div class="modal-overlay logout-modal" id="logoutModal">
        <div class="modal-box">
            <span class="logout-icon">🚪</span>
            <div class="modal-title" style="font-size: 1rem;">هل أنت متأكد من تسجيل الخروج؟</div>
            <div class="modal-actions">
                <a href="../auth/logout.php" class="btn-yes">نعم</a>
                <button class="btn-no" onclick="closeLogoutModal()">لا</button>
            </div>
        </div>
    </div>

    <script>
        // Edit Modal
        function openEditModal() {
            document.getElementById('editModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });

        // Logout Modal
        function openLogoutModal() {
            document.getElementById('logoutModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('logoutModal').addEventListener('click', function(e) {
            if (e.target === this) closeLogoutModal();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>