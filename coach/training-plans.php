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

// ============================================================
// إنشاء الجداول إذا لم تكن موجودة
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coaches (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            specialization VARCHAR(100),
            club VARCHAR(100),
            city VARCHAR(50),
            wilaya VARCHAR(50),
            experience_years INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS training_plans (
            id INT PRIMARY KEY AUTO_INCREMENT,
            coach_id INT NOT NULL,
            team_id INT,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            objective TEXT,
            difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'intermediate',
            duration_weeks INT DEFAULT 4,
            sessions_per_week INT DEFAULT 3,
            exercises TEXT,
            video_url VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
            INDEX idx_coach_id (coach_id),
            INDEX idx_team_id (team_id),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
} catch (PDOException $e) {
    error_log("Database table creation error: " . $e->getMessage());
}

// ============================================================
// جلب أو إنشاء بيانات المدرب
// ============================================================
$coachId = null;

try {
    $stmt = $pdo->prepare("SELECT id FROM coaches WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $coach = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($coach) {
        $coachId = (int)$coach['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO coaches (user_id, first_name, last_name, specialization, club, city, wilaya, experience_years)
            VALUES (:user_id, :first_name, :last_name, 'كرة القدم', 'شبيبة عنابة', 'عنابة', 'عنابة', 5)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => ''
        ]);
        $coachId = (int)$pdo->lastInsertId();
    }
} catch (PDOException $e) {
    error_log("Coach data error: " . $e->getMessage());
    $coachId = 1; // Fallback
}

// ============================================================
// جلب الفرق للمدرب
// ============================================================
$teams = [];
try {
    $stmt = $pdo->prepare("SELECT id, name FROM teams WHERE coach_id = :coach_id AND is_active = 1 ORDER BY name ASC");
    $stmt->execute(['coach_id' => $coachId]);
    $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Teams fetch error: " . $e->getMessage());
    $teams = [];
}

// ============================================================
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// Delete plan
if (isset($_GET['delete']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $planId = (int)$_GET['id'];
    try {
        // Check if plan exists and belongs to coach
        $stmt = $pdo->prepare("SELECT title FROM training_plans WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $planId, 'coach_id' => $coachId]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($plan) {
            $stmt = $pdo->prepare("DELETE FROM training_plans WHERE id = :id AND coach_id = :coach_id");
            $stmt->execute(['id' => $planId, 'coach_id' => $coachId]);
            $message = '✅ تم حذف خطة التدريب "' . htmlspecialchars($plan['title']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ خطة التدريب غير موجودة';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        error_log("Delete plan error: " . $e->getMessage());
        $message = '❌ حدث خطأ في حذف خطة التدريب';
        $messageType = 'danger';
    }
}

// Add plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_plan'])) {
    $title = trim(htmlspecialchars($_POST['title'] ?? ''));
    $description = trim(htmlspecialchars($_POST['description'] ?? ''));
    $objective = trim(htmlspecialchars($_POST['objective'] ?? ''));
    $difficulty = in_array($_POST['difficulty'] ?? '', ['beginner', 'intermediate', 'advanced']) ? $_POST['difficulty'] : 'intermediate';
    $durationWeeks = max(1, min(52, (int)($_POST['duration_weeks'] ?? 4)));
    $sessionsPerWeek = max(1, min(7, (int)($_POST['sessions_per_week'] ?? 3)));
    $teamId = !empty($_POST['team_id']) ? (int)$_POST['team_id'] : null;
    $exercises = trim(htmlspecialchars($_POST['exercises'] ?? ''));
    $videoUrl = filter_var(trim($_POST['video_url'] ?? ''), FILTER_SANITIZE_URL);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate URL
    if ($videoUrl && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
        $videoUrl = '';
    }
    
    if (empty($title) || empty($description)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO training_plans (
                    coach_id, team_id, title, description, objective, 
                    difficulty, duration_weeks, sessions_per_week, exercises, video_url, is_active
                ) VALUES (
                    :coach_id, :team_id, :title, :description, :objective,
                    :difficulty, :duration_weeks, :sessions_per_week, :exercises, :video_url, :is_active
                )
            ");
            $stmt->execute([
                'coach_id' => $coachId,
                'team_id' => $teamId,
                'title' => $title,
                'description' => $description,
                'objective' => $objective,
                'difficulty' => $difficulty,
                'duration_weeks' => $durationWeeks,
                'sessions_per_week' => $sessionsPerWeek,
                'exercises' => $exercises,
                'video_url' => $videoUrl,
                'is_active' => $isActive
            ]);
            $message = '✅ تم إضافة خطة التدريب "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
            
            // Refresh to show new plan
            header("Location: training-plans.php?success=1");
            exit();
        } catch (PDOException $e) {
            error_log("Add plan error: " . $e->getMessage());
            $message = '❌ حدث خطأ في إضافة خطة التدريب';
            $messageType = 'danger';
        }
    }
}

// Edit plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_plan'])) {
    $planId = (int)$_POST['plan_id'];
    $title = trim(htmlspecialchars($_POST['title'] ?? ''));
    $description = trim(htmlspecialchars($_POST['description'] ?? ''));
    $objective = trim(htmlspecialchars($_POST['objective'] ?? ''));
    $difficulty = in_array($_POST['difficulty'] ?? '', ['beginner', 'intermediate', 'advanced']) ? $_POST['difficulty'] : 'intermediate';
    $durationWeeks = max(1, min(52, (int)($_POST['duration_weeks'] ?? 4)));
    $sessionsPerWeek = max(1, min(7, (int)($_POST['sessions_per_week'] ?? 3)));
    $teamId = !empty($_POST['team_id']) ? (int)$_POST['team_id'] : null;
    $exercises = trim(htmlspecialchars($_POST['exercises'] ?? ''));
    $videoUrl = filter_var(trim($_POST['video_url'] ?? ''), FILTER_SANITIZE_URL);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate URL
    if ($videoUrl && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
        $videoUrl = '';
    }
    
    if (empty($title) || empty($description)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE training_plans SET 
                    team_id = :team_id,
                    title = :title,
                    description = :description,
                    objective = :objective,
                    difficulty = :difficulty,
                    duration_weeks = :duration_weeks,
                    sessions_per_week = :sessions_per_week,
                    exercises = :exercises,
                    video_url = :video_url,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id AND coach_id = :coach_id
            ");
            $stmt->execute([
                'id' => $planId,
                'coach_id' => $coachId,
                'team_id' => $teamId,
                'title' => $title,
                'description' => $description,
                'objective' => $objective,
                'difficulty' => $difficulty,
                'duration_weeks' => $durationWeeks,
                'sessions_per_week' => $sessionsPerWeek,
                'exercises' => $exercises,
                'video_url' => $videoUrl,
                'is_active' => $isActive
            ]);
            $message = '✅ تم تحديث خطة التدريب "' . htmlspecialchars($title) . '" بنجاح';
            $messageType = 'success';
            
            // Refresh
            header("Location: training-plans.php?updated=1");
            exit();
        } catch (PDOException $e) {
            error_log("Edit plan error: " . $e->getMessage());
            $message = '❌ حدث خطأ في تحديث خطة التدريب';
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات خطط التدريب
// ============================================================
$plans = [];
$totalPlans = 0;
$activePlans = 0;

try {
    $stmt = $pdo->prepare("
        SELECT p.*, t.name as team_name 
        FROM training_plans p
        LEFT JOIN teams t ON p.team_id = t.id
        WHERE p.coach_id = :coach_id 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute(['coach_id' => $coachId]);
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalPlans = count($plans);
    $activePlans = count(array_filter($plans, function($p) {
        return $p['is_active'] == 1;
    }));
    
} catch (PDOException $e) {
    error_log("Fetch plans error: " . $e->getMessage());
    $plans = [];
}

// ============================================================
// الحصول على خطة تدريب واحدة للعرض (AJAX)
// ============================================================
if (isset($_GET['get_plan']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $planId = (int)$_GET['id'];
    $singlePlan = null;
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, t.name as team_name 
            FROM training_plans p
            LEFT JOIN teams t ON p.team_id = t.id
            WHERE p.id = :id AND p.coach_id = :coach_id
        ");
        $stmt->execute(['id' => $planId, 'coach_id' => $coachId]);
        $singlePlan = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Fetch single plan error: " . $e->getMessage());
        $singlePlan = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singlePlan) {
            // Sanitize output for JSON
            $singlePlan['title'] = htmlspecialchars($singlePlan['title']);
            $singlePlan['description'] = htmlspecialchars($singlePlan['description']);
            $singlePlan['objective'] = htmlspecialchars($singlePlan['objective'] ?? '');
            $singlePlan['exercises'] = htmlspecialchars($singlePlan['exercises'] ?? '');
            $singlePlan['team_name'] = htmlspecialchars($singlePlan['team_name'] ?? '');
            
            echo json_encode(['success' => true, 'plan' => $singlePlan]);
        } else {
            echo json_encode(['success' => false, 'message' => 'خطة التدريب غير موجودة']);
        }
        exit();
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getDifficultyBadge($difficulty) {
    $badges = [
        'beginner' => '<span class="badge bg-success">مبتدئ</span>',
        'intermediate' => '<span class="badge bg-warning text-dark">متوسط</span>',
        'advanced' => '<span class="badge bg-danger">متقدم</span>'
    ];
    return $badges[$difficulty] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getStatusBadge($isActive) {
    return $isActive 
        ? '<span class="badge bg-success">نشط</span>' 
        : '<span class="badge bg-secondary">غير نشط</span>';
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

// ============================================================
// ✅ تمارين اللياقة العامة مع فيديوهات متوفرة
// ============================================================
$generalExercises = [
    [
        'name' => 'تمرين الضغط (Bench Press)',
        'video' => 'https://www.youtube.com/embed/4Y2ZdHCOXok',
        'sets' => '4 مجموعات × 10-12 تكرار',
        'muscles' => 'صدر، كتفين، ثلاثية الرؤوس'
    ],
    [
        'name' => 'تمارين الضغط (Push Ups)',
        'video' => 'https://www.youtube.com/embed/IODxDxX7Ii4',
        'sets' => '3 مجموعات × 15-20 تكرار',
        'muscles' => 'صدر، ذراعين، بطن'
    ],
    [
        'name' => 'تمرين السكوات (Squats)',
        'video' => 'https://www.youtube.com/embed/ultWZbUMPL8',
        'sets' => '4 مجموعات × 8-12 تكرار',
        'muscles' => 'أرجل، أرداف، بطن'
    ],
    [
        'name' => 'تمارين الطعنات (Lunges)',
        'video' => 'https://www.youtube.com/embed/QOVaHwm-Q6U',
        'sets' => '3 مجموعات × 12-15 تكرار لكل رجل',
        'muscles' => 'أرجل، أرداف، توازن'
    ],
    [
        'name' => 'تمارين السحب (Pull Ups)',
        'video' => 'https://www.youtube.com/embed/eGo4IYlbE5g',
        'sets' => '3 مجموعات × 6-12 تكرار',
        'muscles' => 'ظهر عريض، ذراعين، كتفين'
    ],
    [
        'name' => 'تمارين التجديف (Rows)',
        'video' => 'https://www.youtube.com/embed/6T2EHVj3v9g',
        'sets' => '4 مجموعات × 10-12 تكرار',
        'muscles' => 'ظهر متوسط، كتفين، ذراعين'
    ],
    [
        'name' => 'تمرين الضغط العلوي (Overhead Press)',
        'video' => 'https://www.youtube.com/embed/2yjwXTZQDDI',
        'sets' => '4 مجموعات × 10-12 تكرار',
        'muscles' => 'كتفين، ذراعين، صدر علوي'
    ],
    [
        'name' => 'تمارين الرفع الجانبي (Lateral Raises)',
        'video' => 'https://www.youtube.com/embed/3VcKaXpzqHw',
        'sets' => '3 مجموعات × 12-15 تكرار',
        'muscles' => 'كتف جانبي، ذراعين'
    ],
    [
        'name' => 'تمارين البلانك (Plank)',
        'video' => 'https://www.youtube.com/embed/pSHjTRCQxIw',
        'sets' => '3 مجموعات × 30-60 ثانية',
        'muscles' => 'بطن، ظهر، أرداف'
    ],
    [
        'name' => 'تمارين الكرانش (Crunches)',
        'video' => 'https://www.youtube.com/embed/Xyd_fa5zoEU',
        'sets' => '3 مجموعات × 15-20 تكرار',
        'muscles' => 'بطن علوي، جانبين'
    ],
    [
        'name' => 'الجري (Running)',
        'video' => 'https://www.youtube.com/embed/kVnyY17VS9Y',
        'sets' => '20-30 دقيقة',
        'muscles' => 'قلب، أرجل، جهاز تنفسي'
    ],
    [
        'name' => 'القفز على الحبل (Jump Rope)',
        'video' => 'https://www.youtube.com/embed/FJfQ_3B3DnY',
        'sets' => '3 مجموعات × 1-2 دقيقة',
        'muscles' => 'قلب، أرجل، توازن'
    ]
];

// ============================================================
// ✅ تمارين كرة القدم مع فيديوهات متوفرة
// ============================================================
$footballExercises = [
    [
        'name' => 'تمرير الكرة (Passing)',
        'video' => 'https://www.youtube.com/shorts/-L0dmP8Xga0',
        'sets' => '10 دقائق تمرير ثنائي',
        'muscles' => 'أرجل، توازن، دقة'
    ],
    [
        'name' => 'مراوغة الكرة (Dribbling)',
        'video' => 'https://www.youtube.com/shorts/LgzOiS0_Px0',
        'sets' => '10-15 دقيقة مراوغة بين أقماع',
        'muscles' => 'أرجل، توازن، تحكم بالكرة'
    ],
    [
        'name' => 'تسديد الكرة (Shooting)',
        'video' => 'https://www.youtube.com/shorts/1bi1ci-hDXM',
        'sets' => '20 تسديدة على المرمى',
        'muscles' => 'أرجل، توازن، دقة التصويب'
    ],
    [
        'name' => 'التحكم بالكرة (Ball Control)',
        'video' => 'https://www.youtube.com/shorts/2MopQsWaxgo',
        'sets' => '10 دقائق تحكم واستلام',
        'muscles' => 'أرجل، توازن، تنسيق'
    ],
    [
        'name' => 'تمارين الرأس (Heading)',
        'video' => 'https://www.youtube.com/shorts/8iMYfhP3elQ',
        'sets' => '10-15 ضربة رأس',
        'muscles' => 'رقبة، ظهر، توقيت'
    ],
    [
        'name' => 'الجري بالكرة (Running with Ball)',
        'video' => 'https://www.youtube.com/shorts/2OaJPbIgqAg',
        'sets' => '5 × 50 متر جري بالكرة',
        'muscles' => 'أرجل، تحمل، سرعة'
    ],
    [
        'name' => 'تمارين التمرير الطويل (Long Passing)',
        'video' => 'https://www.youtube.com/embed/9MhHZgZdFjM',
        'sets' => '10 تمريرات طويلة',
        'muscles' => 'أرجل، دقة، قوة'
    ],
    [
        'name' => 'تمارين التصدي (Goalkeeper Drills)',
        'video' => 'https://www.youtube.com/shorts/Ylq28oK9Dgg',
        'sets' => '10-15 تصدي',
        'muscles' => 'أرجل، ذراعين، ردود فعل'
    ],
    [
        'name' => 'تمارين التحمل (Endurance)',
        'video' => 'https://www.youtube.com/shorts/fz3bdDaxwZg',
        'sets' => '15-20 دقيقة جري متواصل',
        'muscles' => 'قلب، أرجل، تحمل'
    ],
    [
        'name' => 'تمارين السرعة (Speed Drills)',
        'video' => 'https://www.youtube.com/shorts/21Ok2F_nxm4',
        'sets' => '5 × 30 متر سباق',
        'muscles' => 'أرجل، سرعة، انفجار'
    ],
    [
        'name' => 'تمارين التمرير القصير (Short Passing)',
        'video' => 'https://www.youtube.com/embed/dvGL2fMD1sA',
        'sets' => '10 دقائق تمرير سريع',
        'muscles' => 'أرجل، دقة، تنسيق'
    ],
    [
        'name' => 'تمارين المراوغة المتقدمة (Advanced Dribbling)',
        'video' => 'https://www.youtube.com/embed/HwV7G8Sf7XI',
        'sets' => '15 دقيقة مراوغة متقدمة',
        'muscles' => 'أرجل، توازن، تحكم'
    ]
];

// دمج جميع التمارين
$allExercises = array_merge($generalExercises, $footballExercises);

// Check for success message from redirect
if (isset($_GET['success']) || isset($_GET['updated'])) {
    $message = isset($_GET['success']) ? '✅ تم إضافة خطة التدريب بنجاح' : '✅ تم تحديث خطة التدريب بنجاح';
    $messageType = 'success';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطط التدريب | FitArabia</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #0f172a; color: #f1f5f9; min-height: 100vh; }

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

        .plan-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .plan-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .plan-card .plan-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; flex-wrap: wrap; gap: 8px; }
        .plan-card .plan-title { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .plan-card .plan-meta { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0; }
        .plan-card .plan-meta .meta-item { font-size: 0.8rem; color: #94a3b8; background: rgba(255,255,255,0.03); padding: 2px 12px; border-radius: 12px; }
        .plan-card .plan-meta .meta-item strong { color: #f1f5f9; }
        .plan-card .plan-description { color: #94a3b8; font-size: 0.9rem; margin: 8px 0; line-height: 1.6; }
        
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            margin: 12px 0;
            background: #000;
        }
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 12px;
        }
        
        .plan-exercises {
            background: rgba(255,255,255,0.03);
            border-radius: 8px;
            padding: 10px 14px;
            margin: 10px 0;
            font-size: 0.85rem;
            color: #81c784;
        }
        .plan-exercises .exercise-item {
            padding: 6px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
        }
        .plan-exercises .exercise-item:last-child { border-bottom: none; }
        .plan-exercises .exercise-item .ex-name { color: #f1f5f9; }
        .plan-exercises .exercise-item .ex-detail { color: #94a3b8; font-size: 0.75rem; }
        .plan-exercises .exercise-item .ex-type {
            font-size: 0.6rem;
            padding: 1px 10px;
            border-radius: 10px;
            background: rgba(76,175,80,0.15);
            color: #4caf50;
        }
        .plan-exercises .exercise-item .ex-type.football {
            background: rgba(255,152,0,0.15);
            color: #ff9800;
        }

        .plan-card .plan-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 6px; }
        .plan-card .plan-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .plan-card .plan-footer .actions { display: flex; gap: 6px; }
        .plan-card .plan-footer .actions .btn-action {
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
        .plan-card .plan-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .plan-card .plan-footer .actions .btn-action.danger:hover {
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
            max-width: 650px;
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
        .modal-actions .btn-save { flex: 1; background: #2d8f47; border: none; border-radius: 12px; padding: 12px; font-weight: 700; color: white; font-family: 'Tajawal', sans-serif; }
        .modal-actions .btn-save:hover { background: #1f7a3a; }
        .modal-actions .btn-cancel { flex: 1; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 12px; font-weight: 600; color: #94a3b8; font-family: 'Tajawal', sans-serif; }
        .modal-actions .btn-cancel:hover { background: rgba(255,255,255,0.1); }

        .exercise-tabs { display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
        .exercise-tabs .tab-btn {
            padding: 6px 16px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            background: transparent;
            color: #94a3b8;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
        }
        .exercise-tabs .tab-btn:hover { background: rgba(255,255,255,0.05); }
        .exercise-tabs .tab-btn.active { background: #2d8f47; border-color: #2d8f47; color: #ffffff; }
        .exercise-tabs .tab-btn.football-tab.active { background: #ff9800; border-color: #ff9800; }

        .suggested-exercise {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: rgba(255,255,255,0.03);
            border-radius: 8px;
            margin-bottom: 6px;
            cursor: pointer;
            transition: 0.2s;
            border: 1px solid transparent;
        }
        .suggested-exercise:hover { border-color: rgba(45,143,71,0.3); background: rgba(45,143,71,0.05); }
        .suggested-exercise .ex-icon { font-size: 1.2rem; }
        .suggested-exercise .ex-info { flex: 1; }
        .suggested-exercise .ex-info .ex-name { color: #f1f5f9; font-size: 0.9rem; }
        .suggested-exercise .ex-info .ex-detail { color: #94a3b8; font-size: 0.75rem; }
        .suggested-exercise .ex-type-badge { font-size: 0.55rem; padding: 1px 8px; border-radius: 10px; background: rgba(76,175,80,0.15); color: #4caf50; }
        .suggested-exercise .ex-type-badge.football { background: rgba(255,152,0,0.15); color: #ff9800; }
        .suggested-exercise .ex-video-btn {
            background: rgba(255,255,255,0.05);
            border: none;
            color: #94a3b8;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            cursor: pointer;
            transition: 0.2s;
            font-family: 'Tajawal', sans-serif;
        }
        .suggested-exercise .ex-video-btn:hover { background: rgba(45,143,71,0.15); color: #4ade80; }

        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state .emoji { font-size: 4rem; display: block; }
        .empty-state h4 { color: #e2e8f0; margin-top: 12px; }
        .empty-state p { color: #94a3b8; font-size: 0.9rem; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-overlay.open {
                display: block;
            }

            .main-content {
                margin-right: 0;
                padding: 20px;
            }

            .hamburger {
                display: flex;
            }
        }

        @media (max-width: 768px) {
            .header { padding: 10px 14px; }
            .header .brand h5 { font-size: 1rem; }
            .container-custom { padding: 12px; }
            .modal-box .form-row { grid-template-columns: 1fr; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .plan-exercises .exercise-item { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
            .plan-card { padding: 16px; }
            .suggested-exercise { flex-wrap: wrap; }
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb {
            background: #2d8f47;
            border-radius: 10px;
        }
        
        /* Loading spinner */
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }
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
        <a href="training-plans.php" class="nav-item active">
            <i class="fas fa-clipboard-list"></i> خطط التدريب
        </a>
        <a href="matches.php" class="nav-item">
            <i class="fas fa-futbol"></i> المباريات
        </a>
        <a href="statistics.php" class="nav-item">
            <i class="fas fa-chart-bar"></i> الإحصائيات
        </a>
        <a href="profile.php" class="nav-item">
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
                <p class="name"><?= htmlspecialchars($userName) ?></p>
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
                <div class="icon">📋</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>خطط التدريب</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 مدرب</span>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة خطة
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

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalPlans ?></div>
                        <div class="stat-label">إجمالي الخطط</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $activePlans ?></div>
                        <div class="stat-label">خطط نشطة</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $totalPlans - $activePlans ?></div>
                        <div class="stat-label">خطط غير نشطة</div>
                    </div>
                </div>
            </div>

            <?php if (empty($plans)): ?>
                <div class="empty-state">
                    <span class="emoji">📋</span>
                    <h4>لا توجد خطط تدريب</h4>
                    <p>قم بإضافة خطة تدريب جديدة لبدء إدارة خططك</p>
                    <button class="btn btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة خطة جديدة</button>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($plans as $plan): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="plan-card">
                            <div class="plan-header">
                                <div>
                                    <div class="plan-title"><?= htmlspecialchars($plan['title']) ?></div>
                                    <div class="plan-meta">
                                        <span class="meta-item"><?= getDifficultyBadge($plan['difficulty']) ?></span>
                                        <span class="meta-item"><?= getStatusBadge($plan['is_active']) ?></span>
                                        <?php if ($plan['team_name']): ?>
                                        <span class="meta-item">🏆 <strong><?= htmlspecialchars($plan['team_name']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="font-size: 1.8rem;">📋</div>
                            </div>

                            <div class="plan-description">
                                <?= nl2br(htmlspecialchars(substr($plan['description'], 0, 120) . (strlen($plan['description']) > 120 ? '...' : ''))) ?>
                            </div>

                            <div class="plan-meta">
                                <span class="meta-item">⏱️ <strong><?= (int)$plan['duration_weeks'] ?></strong> أسبوع</span>
                                <span class="meta-item">📅 <strong><?= (int)$plan['sessions_per_week'] ?></strong> جلسة/أسبوع</span>
                                <?php if ($plan['objective']): ?>
                                <span class="meta-item">🎯 <strong><?= htmlspecialchars($plan['objective']) ?></strong></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($plan['video_url']): ?>
                            <div class="video-container">
                                <iframe src="<?= htmlspecialchars($plan['video_url']) ?>" 
                                        title="<?= htmlspecialchars($plan['title']) ?>"
                                        frameborder="0" 
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                        allowfullscreen>
                                </iframe>
                            </div>
                            <?php endif; ?>

                            <?php if ($plan['exercises']): 
                                $exercises = explode("\n", $plan['exercises']);
                            ?>
                            <div class="plan-exercises">
                                <div style="font-weight:600; color:#f1f5f9; margin-bottom:6px;">
                                    <i class="fas fa-dumbbell"></i> التمارين:
                                </div>
                                <?php 
                                $displayed = 0;
                                foreach ($exercises as $exercise): 
                                    $ex = trim($exercise);
                                    if (empty($ex) || $displayed >= 4) continue;
                                    $matched = null;
                                    foreach ($allExercises as $se) {
                                        if (strpos($ex, $se['name']) !== false) {
                                            $matched = $se;
                                            break;
                                        }
                                    }
                                    $isFootball = false;
                                    foreach ($footballExercises as $fe) {
                                        if (strpos($ex, $fe['name']) !== false) {
                                            $isFootball = true;
                                            break;
                                        }
                                    }
                                    $displayed++;
                                ?>
                                <div class="exercise-item">
                                    <div>
                                        <span class="ex-name"><?= htmlspecialchars($ex) ?></span>
                                        <?php if ($matched): ?>
                                        <span class="ex-type <?= $isFootball ? 'football' : '' ?>">
                                            <?= $isFootball ? '⚽ كرة قدم' : '💪 لياقة' ?>
                                        </span>
                                        <span style="font-size:0.6rem; color:#4caf50; background:rgba(76,175,80,0.15); padding:1px 8px; border-radius:10px;">
                                            <i class="fas fa-video"></i> فيديو
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($matched): ?>
                                    <button class="btn btn-sm btn-outline-success" onclick="event.stopPropagation(); window.open('<?= htmlspecialchars($matched['video']) ?>', '_blank')" style="font-size:0.6rem; padding:2px 10px; border-radius:12px;">
                                        <i class="fas fa-play"></i> مشاهدة
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <?php if (count($exercises) > 4): ?>
                                <div style="font-size:0.7rem; color:#94a3b8; text-align:center; margin-top:4px;">
                                    +<?= count($exercises) - 4 ?> تمارين أخرى
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <div class="plan-footer">
                                <div class="info">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($plan['created_at']) ?>
                                </div>
                                <div class="actions">
                                    <button class="btn-action" title="عرض التفاصيل" onclick="viewPlan(<?= (int)$plan['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action" title="تعديل" onclick="openEditModal(<?= (int)$plan['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action danger" title="حذف" onclick="deletePlan(<?= (int)$plan['id'] ?>, '<?= htmlspecialchars($plan['title']) ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($plans) ?> خطة تدريب
                </div>
            <?php endif; ?>

            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لخطط التدريب
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📝 خطط تدريبية متنوعة تناسب جميع المستويات
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 تابع تقدم اللاعبين مع كل خطة
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            🔄 قم بتحديث الخطط بناءً على أداء اللاعبين
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة خطة ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-plus-circle"></i> إضافة خطة تدريب</div>
            <form method="POST" action="">
                <input type="hidden" name="add_plan" value="1">

                <div class="mb-3">
                    <label class="form-label">عنوان الخطة <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="مثال: خطة تحضيرية للموسم" required maxlength="150">
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="3" placeholder="وصف تفصيلي للخطة" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">الهدف</label>
                    <input type="text" name="objective" class="form-control" placeholder="مثال: تحسين اللياقة البدنية">
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المستوى</label>
                        <select name="difficulty" class="form-select">
                            <option value="beginner">مبتدئ</option>
                            <option value="intermediate" selected>متوسط</option>
                            <option value="advanced">متقدم</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المدة (أسابيع)</label>
                        <input type="number" name="duration_weeks" class="form-control" value="4" min="1" max="52">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">جلسات/أسبوع</label>
                        <input type="number" name="sessions_per_week" class="form-control" value="3" min="1" max="7">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الفريق المستهدف</label>
                        <select name="team_id" class="form-select">
                            <option value="">بدون فريق</option>
                            <?php foreach ($teams as $team): ?>
                            <option value="<?= (int)$team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">التمارين (سطر لكل تمرين)</label>
                    <textarea name="exercises" id="exercisesTextarea" class="form-control" rows="4" placeholder="مثال:&#10;تمرين الضغط 4×12&#10;تمارين السكوات 4×10"></textarea>
                    
                    <div style="margin-top:8px;">
                        <label class="form-label" style="font-size:0.8rem;">💡 تمارين مقترحة:</label>
                        
                        <div class="exercise-tabs">
                            <button type="button" class="tab-btn active" onclick="showExercises('general', this)">💪 لياقة عامة</button>
                            <button type="button" class="tab-btn football-tab" onclick="showExercises('football', this)">⚽ كرة قدم</button>
                        </div>
                        
                        <div id="generalExercisesList" style="max-height:200px; overflow-y:auto;">
                            <?php foreach ($generalExercises as $ex): ?>
                            <div class="suggested-exercise" onclick="addExercise('<?= htmlspecialchars($ex['name']) ?>')">
                                <span class="ex-icon">💪</span>
                                <div class="ex-info">
                                    <div class="ex-name"><?= htmlspecialchars($ex['name']) ?></div>
                                    <div class="ex-detail"><?= htmlspecialchars($ex['sets']) ?> • <?= htmlspecialchars($ex['muscles']) ?></div>
                                </div>
                                <span class="ex-type-badge">لياقة</span>
                                <button type="button" class="ex-video-btn" onclick="event.stopPropagation(); window.open('<?= htmlspecialchars($ex['video']) ?>', '_blank')">
                                    <i class="fas fa-play"></i> فيديو
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div id="footballExercisesList" style="max-height:200px; overflow-y:auto; display:none;">
                            <?php foreach ($footballExercises as $ex): ?>
                            <div class="suggested-exercise" onclick="addExercise('<?= htmlspecialchars($ex['name']) ?>')">
                                <span class="ex-icon">⚽</span>
                                <div class="ex-info">
                                    <div class="ex-name"><?= htmlspecialchars($ex['name']) ?></div>
                                    <div class="ex-detail"><?= htmlspecialchars($ex['sets']) ?> • <?= htmlspecialchars($ex['muscles']) ?></div>
                                </div>
                                <span class="ex-type-badge football">كرة قدم</span>
                                <button type="button" class="ex-video-btn" onclick="event.stopPropagation(); window.open('<?= htmlspecialchars($ex['video']) ?>', '_blank')">
                                    <i class="fas fa-play"></i> فيديو
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">رابط فيديو توضيحي للخطة</label>
                    <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/embed/...">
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

    <!-- ===== MODAL: تعديل خطة ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل خطة التدريب</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_plan" value="1">
                <input type="hidden" name="plan_id" id="edit_plan_id">

                <div class="mb-3">
                    <label class="form-label">عنوان الخطة <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="edit_title" class="form-control" required maxlength="150">
                </div>

                <div class="mb-3">
                    <label class="form-label">الوصف <span class="text-danger">*</span></label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">الهدف</label>
                    <input type="text" name="objective" id="edit_objective" class="form-control">
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المستوى</label>
                        <select name="difficulty" id="edit_difficulty" class="form-select">
                            <option value="beginner">مبتدئ</option>
                            <option value="intermediate">متوسط</option>
                            <option value="advanced">متقدم</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المدة (أسابيع)</label>
                        <input type="number" name="duration_weeks" id="edit_duration_weeks" class="form-control" min="1" max="52">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">جلسات/أسبوع</label>
                        <input type="number" name="sessions_per_week" id="edit_sessions_per_week" class="form-control" min="1" max="7">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الفريق المستهدف</label>
                        <select name="team_id" id="edit_team_id" class="form-select">
                            <option value="">بدون فريق</option>
                            <?php foreach ($teams as $team): ?>
                            <option value="<?= (int)$team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">التمارين (سطر لكل تمرين)</label>
                    <textarea name="exercises" id="edit_exercises" class="form-control" rows="4"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">رابط فيديو توضيحي</label>
                    <input type="url" name="video_url" id="edit_video_url" class="form-control" placeholder="https://www.youtube.com/embed/...">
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

    <!-- ===== MODAL: عرض تفاصيل الخطة ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-info-circle"></i> تفاصيل خطة التدريب</div>
            <div id="viewContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-secondary w-100 mt-3" onclick="closeViewModal()" style="border-radius:12px; padding:12px; font-family:'Tajawal', sans-serif;">
                إغلاق
            </button>
        </div>
    </div>

    <script>
        // ============================================================
        // SHOW EXERCISES BY TYPE
        // ============================================================
        function showExercises(type, btn) {
            document.querySelectorAll('.exercise-tabs .tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            if (type === 'general') {
                document.getElementById('generalExercisesList').style.display = 'block';
                document.getElementById('footballExercisesList').style.display = 'none';
            } else {
                document.getElementById('generalExercisesList').style.display = 'none';
                document.getElementById('footballExercisesList').style.display = 'block';
            }
        }

        // ============================================================
        // ADD EXERCISE TO TEXTAREA
        // ============================================================
        function addExercise(exerciseName) {
            const textarea = document.getElementById('exercisesTextarea');
            if (textarea) {
                const current = textarea.value;
                const newValue = current ? current + '\n' + exerciseName : exerciseName;
                textarea.value = newValue;
                textarea.focus();
            }
        }

        // ============================================================
        // ADD MODAL
        // ============================================================
        function openAddModal() {
            document.getElementById('addModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            document.getElementById('generalExercisesList').style.display = 'block';
            document.getElementById('footballExercisesList').style.display = 'none';
            document.querySelectorAll('.exercise-tabs .tab-btn').forEach(b => b.classList.remove('active'));
            const firstTab = document.querySelector('.exercise-tabs .tab-btn');
            if (firstTab) firstTab.classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // EDIT MODAL
        // ============================================================
        function openEditModal(planId) {
            fetch('training-plans.php?get_plan=1&id=' + planId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.plan;
                        document.getElementById('edit_plan_id').value = p.id;
                        document.getElementById('edit_title').value = p.title || '';
                        document.getElementById('edit_description').value = p.description || '';
                        document.getElementById('edit_objective').value = p.objective || '';
                        document.getElementById('edit_difficulty').value = p.difficulty || 'intermediate';
                        document.getElementById('edit_duration_weeks').value = p.duration_weeks || 4;
                        document.getElementById('edit_sessions_per_week').value = p.sessions_per_week || 3;
                        document.getElementById('edit_team_id').value = p.team_id || '';
                        document.getElementById('edit_exercises').value = p.exercises || '';
                        document.getElementById('edit_video_url').value = p.video_url || '';
                        document.getElementById('edit_is_active').checked = p.is_active == 1;
                        
                        document.getElementById('editModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات الخطة');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات الخطة');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewPlan(planId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('training-plans.php?get_plan=1&id=' + planId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.plan;
                        const difficultyMap = {
                            'beginner': '🟢 مبتدئ',
                            'intermediate': '🟡 متوسط',
                            'advanced': '🔴 متقدم'
                        };
                        
                        let exercisesHtml = '';
                        if (p.exercises) {
                            const exList = p.exercises.split('\n').filter(e => e.trim());
                            exercisesHtml = exList.map(e => `• ${e.trim()}`).join('<br>');
                        }
                        
                        let videoHtml = '';
                        if (p.video_url) {
                            videoHtml = `
                                <div style="margin:12px 0;">
                                    <div class="video-container">
                                        <iframe src="${p.video_url}" 
                                                title="${p.title}"
                                                frameborder="0" 
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                                allowfullscreen>
                                        </iframe>
                                    </div>
                                </div>
                            `;
                        }
                        
                        const createdDate = p.created_at ? new Date(p.created_at).toLocaleDateString('ar-EG') : '-';
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:3rem; background:rgba(45,143,71,0.1); width:80px; height:80px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    📋
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${p.title}</h4>
                                <div style="display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:4px;">
                                    <span class="badge ${p.is_active ? 'bg-success' : 'bg-secondary'}">${p.is_active ? 'نشط' : 'غير نشط'}</span>
                                    <span class="badge ${p.difficulty === 'beginner' ? 'bg-success' : p.difficulty === 'intermediate' ? 'bg-warning text-dark' : 'bg-danger'}">${difficultyMap[p.difficulty]}</span>
                                    ${p.team_name ? `<span class="badge bg-info">🏆 ${p.team_name}</span>` : ''}
                                </div>
                            </div>
                            <div style="margin-bottom:10px;">
                                <div style="color:#94a3b8; font-size:0.85rem;">📝 الوصف:</div>
                                <div style="color:#f1f5f9;">${p.description}</div>
                            </div>
                            ${p.objective ? `
                            <div style="margin-bottom:10px;">
                                <div style="color:#94a3b8; font-size:0.85rem;">🎯 الهدف:</div>
                                <div style="color:#f1f5f9;">${p.objective}</div>
                            </div>
                            ` : ''}
                            <div style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:10px;">
                                <div><span style="color:#94a3b8;">⏱️ المدة:</span> <strong style="color:#f1f5f9;">${p.duration_weeks} أسبوع</strong></div>
                                <div><span style="color:#94a3b8;">📅 الجلسات:</span> <strong style="color:#f1f5f9;">${p.sessions_per_week} جلسة/أسبوع</strong></div>
                                <div><span style="color:#94a3b8;">📅 تاريخ الإضافة:</span> <strong style="color:#f1f5f9;">${createdDate}</strong></div>
                            </div>
                            ${videoHtml}
                            ${exercisesHtml ? `
                            <div style="background:rgba(255,255,255,0.03); border-radius:8px; padding:12px; margin-top:10px;">
                                <div style="color:#81c784; font-weight:600; margin-bottom:6px;">💪 التمارين:</div>
                                <div style="color:#f1f5f9; line-height:1.8; font-size:0.9rem;">${exercisesHtml}</div>
                            </div>
                            ` : ''}
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على الخطة</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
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
        // DELETE PLAN
        // ============================================================
        function deletePlan(planId, planName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف خطة التدريب "${planName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + planId;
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

        // ============================================================
        // TOGGLE SIDEBAR ON MOBILE
        // ============================================================
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
        }

        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('open');
            this.classList.remove('open');
        });

        console.log('📋 FitArabia - Training Plans');
        console.log('📊 Total plans:', <?= $totalPlans ?>);
        console.log('✅ Active plans:', <?= $activePlans ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>