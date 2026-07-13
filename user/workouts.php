<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// جلب بيانات المستخدم
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user = null;
}

// مستوى المستخدم
$userLevel = $user['fitness_level'] ?? 'beginner';

// ============================================================
// قائمة التمارين مع فيديوهات متاحة (تم التحقق منها)
// ============================================================
$workouts = [
    'chest' => [
        'name' => 'تمارين الصدر',
        'name_ar' => 'تمارين الصدر 💪',
        'icon' => '💪',
        'exercises' => [
            [
                'id' => 1,
                'name' => 'تمرين الضغط (Bench Press)',
                'name_ar' => 'تمرين الضغط بالبار',
                'description' => 'تمرين أساسي لتقوية عضلات الصدر والكتفين والذراعين',
                'sets' => '4 مجموعات × 10-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/4Y2ZdHCOXok',
                'difficulty' => 'intermediate',
                'muscles' => ['صدر', 'كتفين', 'ثلاثية الرؤوس']
            ],
            [
                'id' => 2,
                'name' => 'تمارين الضغط (Push Ups)',
                'name_ar' => 'تمارين الضغط',
                'description' => 'تمرين رائع للصدر والذراعين بدون معدات',
                'sets' => '3 مجموعات × 15-20 تكرار',
                'video_url' => 'https://www.youtube.com/embed/IODxDxX7Ii4',
                'difficulty' => 'beginner',
                'muscles' => ['صدر', 'ذراعين', 'بطن']
            ],
            [
                'id' => 3,
                'name' => 'تمارين الذبابة (Dumbbell Fly)',
                'name_ar' => 'تمارين الذبابة بالدمبل',
                'description' => 'تمرين ممتاز لعزل عضلات الصدر الداخلية',
                'sets' => '4 مجموعات × 12-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/eozdVDA78K0',
                'difficulty' => 'intermediate',
                'muscles' => ['صدر داخلي', 'كتفين']
            ],
            [
                'id' => 4,
                'name' => 'تمرين الضغط المائل (Incline Press)',
                'name_ar' => 'تمرين الضغط المائل',
                'description' => 'يركز على الجزء العلوي من الصدر',
                'sets' => '4 مجموعات × 10-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/O9A7lYhKDE0',
                'difficulty' => 'advanced',
                'muscles' => ['صدر علوي', 'كتفين']
            ]
        ]
    ],
    'legs' => [
        'name' => 'تمارين الأرجل',
        'name_ar' => 'تمارين الأرجل 🦵',
        'icon' => '🦵',
        'exercises' => [
            [
                'id' => 5,
                'name' => 'تمرين السكوات (Squats)',
                'name_ar' => 'تمرين السكوات بالبار',
                'description' => 'تمرين شامل لتقوية الأرجل والأرداف',
                'sets' => '4 مجموعات × 8-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/ultWZbUMPL8',
                'difficulty' => 'intermediate',
                'muscles' => ['أرجل', 'أرداف', 'بطن']
            ],
            [
                'id' => 6,
                'name' => 'تمارين الطعنات (Lunges)',
                'name_ar' => 'تمارين الطعنات',
                'description' => 'تمرين ممتاز لتقوية الأرجل والتوازن',
                'sets' => '3 مجموعات × 12-15 تكرار لكل رجل',
                'video_url' => 'https://www.youtube.com/embed/QOVaHwm-Q6U',
                'difficulty' => 'beginner',
                'muscles' => ['أرجل', 'أرداف', 'توازن']
            ],
            [
                'id' => 7,
                'name' => 'تمارين الضغط على الأرجل (Leg Press)',
                'name_ar' => 'تمرين ضغط الأرجل',
                'description' => 'تمرين آمن لتقوية عضلات الفخذين',
                'sets' => '4 مجموعات × 10-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/IZxyjW7MPJQ',
                'difficulty' => 'beginner',
                'muscles' => ['فخذين', 'أرداف']
            ],
            [
                'id' => 8,
                'name' => 'تمارين رفع الساق (Leg Curls)',
                'name_ar' => 'تمرين رفع الساق',
                'description' => 'يقوي أوتار الركبة وعضلات الساق الخلفية',
                'sets' => '3 مجموعات × 12-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/JA5iH8eSg6g',
                'difficulty' => 'intermediate',
                'muscles' => ['أوتار الركبة', 'ساق خلفية']
            ]
        ]
    ],
    'back' => [
        'name' => 'تمارين الظهر',
        'name_ar' => 'تمارين الظهر 🔙',
        'icon' => '🔙',
        'exercises' => [
            [
                'id' => 9,
                'name' => 'تمارين السحب (Pull Ups)',
                'name_ar' => 'تمارين السحب',
                'description' => 'تمرين ممتاز لتوسيع الظهر والعضلات الخلفية',
                'sets' => '3 مجموعات × 6-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/eGo4IYlbE5g',
                'difficulty' => 'advanced',
                'muscles' => ['ظهر عريض', 'ذراعين', 'كتفين']
            ],
            [
                'id' => 10,
                'name' => 'تمارين التجديف (Rows)',
                'name_ar' => 'تمارين التجديف بالدمبل',
                'description' => 'تمرين لتقوية منتصف الظهر والكتفين',
                'sets' => '4 مجموعات × 10-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/6T2EHVj3v9g',
                'difficulty' => 'intermediate',
                'muscles' => ['ظهر متوسط', 'كتفين', 'ذراعين']
            ],
            [
                'id' => 11,
                'name' => 'تمارين الـ Deadlift',
                'name_ar' => 'تمرين الرفعة الميتة',
                'description' => 'تمرين شامل لتقوية الظهر والأرجل والأرداف',
                'sets' => '4 مجموعات × 8-10 تكرار',
                'video_url' => 'https://www.youtube.com/embed/op9kVnSso6Q',
                'difficulty' => 'advanced',
                'muscles' => ['ظهر سفلي', 'أرجل', 'أرداف', 'بطن']
            ]
        ]
    ],
    'shoulders' => [
        'name' => 'تمارين الأكتاف',
        'name_ar' => 'تمارين الأكتاف 🏋️',
        'icon' => '🏋️',
        'exercises' => [
            [
                'id' => 12,
                'name' => 'تمرين الضغط العلوي (Overhead Press)',
                'name_ar' => 'تمرين الضغط العلوي',
                'description' => 'تقوية عضلات الكتفين والذراعين',
                'sets' => '4 مجموعات × 10-12 تكرار',
                'video_url' => 'https://www.youtube.com/embed/2yjwXTZQDDI',
                'difficulty' => 'intermediate',
                'muscles' => ['كتفين', 'ذراعين', 'صدر علوي']
            ],
            [
                'id' => 13,
                'name' => 'تمارين الرفع الجانبي (Lateral Raises)',
                'name_ar' => 'تمارين الرفع الجانبي',
                'description' => 'تمرين لعزل عضلات الكتف الجانبية',
                'sets' => '3 مجموعات × 12-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/3VcKaXpzqHw',
                'difficulty' => 'beginner',
                'muscles' => ['كتف جانبي', 'ذراعين']
            ],
            [
                'id' => 14,
                'name' => 'تمارين الرفع الأمامي (Front Raises)',
                'name_ar' => 'تمارين الرفع الأمامي',
                'description' => 'تمرين لتقوية الجزء الأمامي من الكتفين',
                'sets' => '3 مجموعات × 12-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/0lrLwGkOQ2w',
                'difficulty' => 'beginner',
                'muscles' => ['كتف أمامي', 'صدر']
            ]
        ]
    ],
    'abs' => [
        'name' => 'تمارين البطن',
        'name_ar' => 'تمارين البطن 🔥',
        'icon' => '🔥',
        'exercises' => [
            [
                'id' => 15,
                'name' => 'تمارين البلانك (Plank)',
                'name_ar' => 'تمرين البلانك',
                'description' => 'تمرين متكامل لتقوية عضلات البطن والظهر',
                'sets' => '3 مجموعات × 30-60 ثانية',
                'video_url' => 'https://www.youtube.com/embed/pSHjTRCQxIw',
                'difficulty' => 'beginner',
                'muscles' => ['بطن', 'ظهر', 'أرداف']
            ],
            [
                'id' => 16,
                'name' => 'تمارين الكرانش (Crunches)',
                'name_ar' => 'تمرين الكرانش',
                'description' => 'تمرين كلاسيكي لتقوية عضلات البطن العلوية',
                'sets' => '3 مجموعات × 15-20 تكرار',
                'video_url' => 'https://www.youtube.com/embed/Xyd_fa5zoEU',
                'difficulty' => 'beginner',
                'muscles' => ['بطن علوي', 'جانبين']
            ],
            [
                'id' => 17,
                'name' => 'تمارين رفع الساقين (Leg Raises)',
                'name_ar' => 'تمرين رفع الساقين',
                'description' => 'تمرين لتقوية عضلات البطن السفلية',
                'sets' => '3 مجموعات × 12-15 تكرار',
                'video_url' => 'https://www.youtube.com/embed/JB2oyawG9KI',
                'difficulty' => 'intermediate',
                'muscles' => ['بطن سفلي', 'أرجل']
            ],
            [
                'id' => 18,
                'name' => 'تمارين الدراجة (Bicycle Crunches)',
                'name_ar' => 'تمرين الدراجة',
                'description' => 'تمرين ممتاز للبطن والجانبين',
                'sets' => '3 مجموعات × 15-20 تكرار',
                'video_url' => 'https://www.youtube.com/embed/9p2XOoWogG0',
                'difficulty' => 'intermediate',
                'muscles' => ['بطن', 'جانبين', 'أرجل']
            ]
        ]
    ],
    'cardio' => [
        'name' => 'تمارين القلب',
        'name_ar' => 'تمارين القلب ❤️',
        'icon' => '❤️',
        'exercises' => [
            [
                'id' => 19,
                'name' => 'الجري (Running)',
                'name_ar' => 'الجري',
                'description' => 'تمرين ممتاز لصحة القلب وحرق الدهون',
                'sets' => '20-30 دقيقة',
                'video_url' => 'https://www.youtube.com/embed/kVnyY17VS9Y',
                'difficulty' => 'beginner',
                'muscles' => ['قلب', 'أرجل', 'جهاز تنفسي']
            ],
            [
                'id' => 20,
                'name' => 'القفز على الحبل (Jump Rope)',
                'name_ar' => 'القفز على الحبل',
                'description' => 'تمرين قوي لحرق السعرات وتقوية القلب',
                'sets' => '3 مجموعات × 1-2 دقيقة',
                'video_url' => 'https://www.youtube.com/embed/FJfQ_3B3DnY',
                'difficulty' => 'intermediate',
                'muscles' => ['قلب', 'أرجل', 'توازن']
            ]
        ]
    ]
];

// الحصول على اليوم الحالي لتحديد التمرين الموصى به
$currentDay = date('N');
$dayMapping = [
    1 => 'chest',
    2 => 'legs',
    3 => 'back',
    4 => 'shoulders',
    5 => 'abs',
    6 => 'cardio',
    7 => 'chest'
];
$recommendedDay = $dayMapping[$currentDay] ?? 'chest';

// الحصول على نوع التمرين المحدد من URL
$selectedType = isset($_GET['type']) ? $_GET['type'] : $recommendedDay;
if (!isset($workouts[$selectedType])) {
    $selectedType = 'chest';
}

// فلتر المستوى
$levelFilter = isset($_GET['level']) ? $_GET['level'] : 'all';

// تصفية التمارين حسب المستوى
function filterExercisesByLevel($exercises, $level) {
    if ($level === 'all') return $exercises;
    return array_filter($exercises, function($ex) use ($level) {
        return $ex['difficulty'] === $level;
    });
}

// إحصاءات المستخدم
try {
    $statsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_workouts,
            SUM(duration_minutes) as total_minutes,
            SUM(calories_burned) as total_calories
        FROM user_workouts 
        WHERE user_id = :user_id AND is_completed = 1
    ");
    $statsStmt->execute(['user_id' => $userId]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total_workouts' => 0, 'total_minutes' => 0, 'total_calories' => 0];
}

// معالجة إتمام تمرين
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_workout'])) {
    $exerciseId = (int)$_POST['exercise_id'];
    $exerciseName = $_POST['exercise_name'] ?? '';
    $duration = (int)$_POST['duration'] ?? 30;
    $calories = (int)$_POST['calories'] ?? 200;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_workouts (user_id, title, duration_minutes, calories_burned, is_completed, completed_at, created_at)
            VALUES (:user_id, :title, :duration, :calories, 1, NOW(), NOW())
        ");
        $stmt->execute([
            'user_id' => $userId,
            'title' => $exerciseName,
            'duration' => $duration,
            'calories' => $calories
        ]);
        $message = '<div class="alert alert-success">✅ تم إكمال التمرين بنجاح! 🔥</div>';
        
        $stats['total_workouts']++;
        $stats['total_minutes'] += $duration;
        $stats['total_calories'] += $calories;
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">❌ حدث خطأ في تسجيل التمرين</div>';
    }
}

// الحصول على التمارين المصفاة
$filteredExercises = filterExercisesByLevel($workouts[$selectedType]['exercises'], $levelFilter);

// ترجمة المستوى
$levelLabels = [
    'beginner' => 'مبتدئ',
    'intermediate' => 'متوسط',
    'advanced' => 'متقدم'
];
$userLevelLabel = $levelLabels[$userLevel] ?? 'مبتدئ';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التمارين | FitArabia</title>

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
        }

        .header {
            background: #ffffff;
            padding: 16px 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eef2f6;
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

        .container-custom {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px 16px;
        }

        .card-workout {
            background: #ffffff;
            border-radius: 20px;
            padding: 20px 24px;
            border: 1px solid #eef2f6;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: 0.2s;
        }

        .card-workout:hover {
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
        }

        .category-btn {
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 16px;
            padding: 10px 14px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            color: #475569;
            display: block;
            height: 100%;
        }

        .category-btn:hover {
            border-color: #2d8f47;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .category-btn.active {
            border-color: #2d8f47;
            background: #f0fdf4;
            color: #2d8f47;
        }

        .category-btn .emoji {
            font-size: 1.8rem;
            display: block;
        }

        .category-btn .label {
            font-weight: 600;
            font-size: 0.75rem;
            margin-top: 4px;
        }

        .exercise-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid #eef2f6;
            transition: 0.2s;
        }

        .exercise-card:hover {
            border-color: #2d8f47;
        }

        .exercise-card .exercise-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 8px;
        }

        .exercise-card .exercise-name {
            font-weight: 700;
            font-size: 1rem;
            color: #0b1e2b;
        }

        .exercise-card .difficulty-badge {
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            background: #e2e8f0;
            color: #475569;
        }

        .difficulty-badge.beginner { background: #dbeafe; color: #2563eb; }
        .difficulty-badge.intermediate { background: #fef3c7; color: #d97706; }
        .difficulty-badge.advanced { background: #fce4ec; color: #dc2626; }

        .exercise-card .description {
            color: #64748b;
            font-size: 0.85rem;
            margin: 6px 0 8px;
        }

        .exercise-card .muscles {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-bottom: 8px;
        }

        .exercise-card .muscles span {
            background: #e2e8f0;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            color: #475569;
        }

        .exercise-card .sets {
            font-weight: 600;
            font-size: 0.85rem;
            color: #2d8f47;
        }

        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            margin-top: 12px;
        }

        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 12px;
        }

        .btn-complete {
            background: #2d8f47;
            border: none;
            border-radius: 12px;
            padding: 8px 20px;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            transition: 0.2s;
        }

        .btn-complete:hover {
            background: #1f7a3a;
        }

        .btn-complete i {
            margin-left: 6px;
        }

        .stat-small {
            text-align: center;
            padding: 10px;
            background: #f8fafc;
            border-radius: 12px;
        }

        .stat-small .number {
            font-size: 1.4rem;
            font-weight: 900;
            color: #0b1e2b;
        }

        .stat-small .label {
            font-size: 0.7rem;
            color: #94a3b8;
            display: block;
        }

        .recommended-badge {
            background: #2d8f47;
            color: white;
            font-size: 0.6rem;
            padding: 2px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        .level-filter-btn {
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 20px;
            padding: 4px 16px;
            font-size: 0.8rem;
            font-weight: 500;
            color: #64748b;
            transition: 0.2s;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .level-filter-btn:hover {
            border-color: #2d8f47;
        }

        .level-filter-btn.active {
            background: #2d8f47;
            border-color: #2d8f47;
            color: white;
        }

        .user-level-badge {
            background: #2d8f47;
            color: white;
            padding: 2px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .header {
                padding: 12px 16px;
            }
            .container-custom {
                padding: 12px;
            }
            .card-workout {
                padding: 16px;
            }
            .category-btn .emoji {
                font-size: 1.4rem;
            }
            .exercise-card .exercise-header {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="brand">
            <div class="icon">💪</div>
            <div>
                <h5>FitArabia</h5>
                <small>🏋️ التمارين</small>
            </div>
        </div>
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-right"></i> رجوع
        </a>
    </div>

    <div class="container-custom">

        <?= $message ?>

        <!-- Stats -->
        <div class="card-workout">
            <div class="card-title">
                <i class="fas fa-chart-simple"></i> إحصائياتك
                <span class="user-level-badge ms-auto">مستواك: <?= $userLevelLabel ?></span>
            </div>
            <div class="row g-2">
                <div class="col-4">
                    <div class="stat-small">
                        <div class="number"><?= $stats['total_workouts'] ?? 0 ?></div>
                        <span class="label">تمارين مكتملة</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-small">
                        <div class="number"><?= $stats['total_minutes'] ?? 0 ?></div>
                        <span class="label">دقائق تدريب</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-small">
                        <div class="number"><?= number_format($stats['total_calories'] ?? 0) ?></div>
                        <span class="label">سعرات محروقة</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categories -->
        <div class="card-workout">
            <div class="card-title">
                <i class="fas fa-tags"></i> اختر نوع التمرين
                <span class="recommended-badge ms-2">⭐ موصى به اليوم</span>
            </div>
            <div class="row g-2">
                <?php foreach ($workouts as $key => $workout): ?>
                <div class="col-4 col-md-2">
                    <a href="?type=<?= $key ?>&level=<?= $levelFilter ?>" class="category-btn <?= $selectedType === $key ? 'active' : '' ?> <?= $key === $recommendedDay ? 'border-success' : '' ?>">
                        <span class="emoji"><?= $workout['icon'] ?></span>
                        <span class="label"><?= $workout['name'] ?></span>
                        <?php if ($key === $recommendedDay): ?>
                        <span style="font-size:0.5rem;color:#2d8f47;">⭐ اليوم</span>
                        <?php endif; ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Level Filter -->
        <div class="card-workout">
            <div class="card-title">
                <i class="fas fa-filter"></i> تصفية حسب المستوى
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="?type=<?= $selectedType ?>&level=all" class="level-filter-btn <?= $levelFilter === 'all' ? 'active' : '' ?>">الكل</a>
                <a href="?type=<?= $selectedType ?>&level=beginner" class="level-filter-btn <?= $levelFilter === 'beginner' ? 'active' : '' ?>">🟢 مبتدئ</a>
                <a href="?type=<?= $selectedType ?>&level=intermediate" class="level-filter-btn <?= $levelFilter === 'intermediate' ? 'active' : '' ?>">🟡 متوسط</a>
                <a href="?type=<?= $selectedType ?>&level=advanced" class="level-filter-btn <?= $levelFilter === 'advanced' ? 'active' : '' ?>">🔴 متقدم</a>
                <span class="text-muted me-auto" style="font-size:0.8rem;padding:4px 0;">
                    <i class="fas fa-info-circle"></i> <?= count($filteredExercises) ?> تمرين متاح
                </span>
            </div>
        </div>

        <!-- Workout Exercises -->
        <div class="card-workout">
            <div class="card-title">
                <i class="fas fa-list"></i>
                <?= $workouts[$selectedType]['name_ar'] ?>
                <span class="badge bg-secondary rounded-pill ms-auto"><?= count($filteredExercises) ?> تمرين</span>
            </div>

            <?php if (empty($filteredExercises)): ?>
                <div class="text-center py-4">
                    <span style="font-size: 3rem;">😅</span>
                    <p style="color: #94a3b8; margin-top: 8px;">لا توجد تمارين لهذا المستوى</p>
                    <a href="?type=<?= $selectedType ?>&level=all" class="btn btn-outline-success">عرض جميع التمارين</a>
                </div>
            <?php else: ?>
                <?php foreach ($filteredExercises as $exercise): ?>
                <div class="exercise-card">
                    <div class="exercise-header">
                        <div>
                            <div class="exercise-name">
                                <?= htmlspecialchars($exercise['name_ar']) ?>
                            </div>
                            <div class="description"><?= htmlspecialchars($exercise['description']) ?></div>
                            <div class="muscles">
                                <?php foreach ($exercise['muscles'] as $muscle): ?>
                                <span>🏷️ <?= $muscle ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="sets">📋 <?= $exercise['sets'] ?></div>
                        </div>
                        <div>
                            <span class="difficulty-badge <?= $exercise['difficulty'] ?>">
                                <?= $exercise['difficulty'] === 'beginner' ? '🟢 مبتدئ' : ($exercise['difficulty'] === 'intermediate' ? '🟡 متوسط' : '🔴 متقدم') ?>
                            </span>
                        </div>
                    </div>

                    <div class="video-container">
                        <iframe src="<?= $exercise['video_url'] ?>" 
                                title="<?= htmlspecialchars($exercise['name']) ?>"
                                frameborder="0" 
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                allowfullscreen>
                        </iframe>
                    </div>

                    <form method="POST" action="" class="mt-2">
                        <input type="hidden" name="exercise_id" value="<?= $exercise['id'] ?>">
                        <input type="hidden" name="exercise_name" value="<?= htmlspecialchars($exercise['name_ar']) ?>">
                        <input type="hidden" name="duration" value="30">
                        <input type="hidden" name="calories" value="<?= rand(150, 350) ?>">
                        <button type="submit" name="complete_workout" class="btn-complete">
                            <i class="fas fa-check-circle"></i> إكمال التمرين
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Tips -->
        <div class="card-workout" style="border-color: #bbf7d0; background: #f0fdf4;">
            <div class="card-title" style="color: #16a34a;">
                <i class="fas fa-lightbulb"></i> نصائح مهمة
            </div>
            <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.9rem; color: #1e293b;">
                <li style="padding: 4px 0;">🔥 • قم بالإحماء لمدة 5-10 دقائق قبل التمرين</li>
                <li style="padding: 4px 0;">💧 • اشرب الماء قبل وأثناء وبعد التمرين</li>
                <li style="padding: 4px 0;">🧘 • لا تنسى تمارين الإطالة بعد التمرين</li>
                <li style="padding: 4px 0;">📈 • زد الوزن أو التكرارات تدريجياً</li>
                <li style="padding: 4px 0;">😴 • احصل على قسط كافٍ من النوم للتعافي</li>
            </ul>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>