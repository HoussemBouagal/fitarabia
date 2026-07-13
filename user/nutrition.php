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

// ============================================================
// قائمة الوجبات الجزائرية مع السعرات والمغذيات
// ============================================================
$algerianMeals = [
    // الإفطار
    'breakfast' => [
        [
            'id' => 1,
            'name' => 'شخشوخة بالبيض',
            'name_ar' => 'شخشوخة بالبيض',
            'calories' => 380,
            'protein' => 18,
            'carbs' => 35,
            'fats' => 18,
            'emoji' => '🍳',
            'type' => 'breakfast',
            'description' => 'طبق جزائري تقليدي بالبيض والطماطم والفلفل'
        ],
        [
            'id' => 2,
            'name' => 'محرشة بالدقيق',
            'name_ar' => 'محرشة بالدقيق',
            'calories' => 420,
            'protein' => 12,
            'carbs' => 55,
            'fats' => 16,
            'emoji' => '🥞',
            'type' => 'breakfast',
            'description' => 'خبز جزائري تقليدي محشي بالخضار'
        ],
        [
            'id' => 3,
            'name' => 'بوريك باللحم والجبن',
            'name_ar' => 'بوريك باللحم والجبن',
            'calories' => 350,
            'protein' => 20,
            'carbs' => 25,
            'fats' => 22,
            'emoji' => '🥮',
            'type' => 'breakfast',
            'description' => 'معجنات جزائرية محشية باللحم المفروم والجبن'
        ],
        [
            'id' => 4,
            'name' => 'الكسكس بالحليب',
            'name_ar' => 'الكسكس بالحليب',
            'calories' => 320,
            'protein' => 10,
            'carbs' => 50,
            'fats' => 8,
            'emoji' => '🥣',
            'type' => 'breakfast',
            'description' => 'كسكس محضر بالحليب والسكر للفطور'
        ],
    ],
    // الغداء
    'lunch' => [
        [
            'id' => 5,
            'name' => 'الكسكس بالخضار واللحم',
            'name_ar' => 'الكسكس بالخضار واللحم',
            'calories' => 580,
            'protein' => 35,
            'carbs' => 65,
            'fats' => 20,
            'emoji' => '🍲',
            'type' => 'lunch',
            'description' => 'طبق جزائري أصلي بالخضار المشكلة واللحم'
        ],
        [
            'id' => 6,
            'name' => 'طاجين الزيتون واللحم',
            'name_ar' => 'طاجين الزيتون واللحم',
            'calories' => 520,
            'protein' => 30,
            'carbs' => 30,
            'fats' => 28,
            'emoji' => '🍖',
            'type' => 'lunch',
            'description' => 'طاجين جزائري باللحم والزيتون والبطاطا'
        ],
        [
            'id' => 7,
            'name' => 'رشتة بالدجاج',
            'name_ar' => 'رشتة بالدجاج',
            'calories' => 500,
            'protein' => 28,
            'carbs' => 55,
            'fats' => 18,
            'emoji' => '🍗',
            'type' => 'lunch',
            'description' => 'أكلة جزائرية بالشعرية والدجاج والحمص'
        ],
        [
            'id' => 8,
            'name' => 'مردود باللحم',
            'name_ar' => 'مردود باللحم',
            'calories' => 540,
            'protein' => 32,
            'carbs' => 40,
            'fats' => 25,
            'emoji' => '🥘',
            'type' => 'lunch',
            'description' => 'طبق جزائري باللحم والبازلاء والجزر'
        ],
        [
            'id' => 9,
            'name' => 'شرمولة بالسمك',
            'name_ar' => 'شرمولة بالسمك',
            'calories' => 420,
            'protein' => 35,
            'carbs' => 15,
            'fats' => 22,
            'emoji' => '🐟',
            'type' => 'lunch',
            'description' => 'سمك مشوي بالتوابل والليمون - أكلة ساحلية جزائرية'
        ],
        [
            'id' => 10,
            'name' => 'دوبارة باللحم المفروم',
            'name_ar' => 'دوبارة باللحم المفروم',
            'calories' => 480,
            'protein' => 25,
            'carbs' => 35,
            'fats' => 24,
            'emoji' => '🥩',
            'type' => 'lunch',
            'description' => 'طبق جزائري باللحم المفروم والبطاطا والطماطم'
        ],
    ],
    // العشاء
    'dinner' => [
        [
            'id' => 11,
            'name' => 'حريرة جزائرية',
            'name_ar' => 'حريرة جزائرية',
            'calories' => 280,
            'protein' => 15,
            'carbs' => 30,
            'fats' => 10,
            'emoji' => '🍜',
            'type' => 'dinner',
            'description' => 'شوربة جزائرية تقليدية بالحمص واللحم'
        ],
        [
            'id' => 12,
            'name' => 'مثلثات بالجبن',
            'name_ar' => 'مثلثات بالجبن',
            'calories' => 250,
            'protein' => 14,
            'carbs' => 20,
            'fats' => 16,
            'emoji' => '🧀',
            'type' => 'dinner',
            'description' => 'معجنات جزائرية بالجبن والبيض'
        ],
        [
            'id' => 13,
            'name' => 'سلطة مشوية',
            'name_ar' => 'سلطة مشوية',
            'calories' => 150,
            'protein' => 6,
            'carbs' => 15,
            'fats' => 8,
            'emoji' => '🥗',
            'type' => 'dinner',
            'description' => 'سلطة خضار مشوية مع زيت الزيتون'
        ],
        [
            'id' => 14,
            'name' => 'بيض بالشخشوخة',
            'name_ar' => 'بيض بالشخشوخة',
            'calories' => 300,
            'protein' => 20,
            'carbs' => 18,
            'fats' => 20,
            'emoji' => '🍳',
            'type' => 'dinner',
            'description' => 'بيض مطبوخ في صلصة الطماطم الحارة'
        ],
    ],
    // وجبات خفيفة
    'snack' => [
        [
            'id' => 15,
            'name' => 'مقروض بالتمر',
            'name_ar' => 'مقروض بالتمر',
            'calories' => 180,
            'protein' => 3,
            'carbs' => 30,
            'fats' => 6,
            'emoji' => '🍪',
            'type' => 'snack',
            'description' => 'حلوى جزائرية تقليدية بالتمر'
        ],
        [
            'id' => 16,
            'name' => 'فواكه موسمية',
            'name_ar' => 'فواكه موسمية',
            'calories' => 120,
            'protein' => 2,
            'carbs' => 25,
            'fats' => 1,
            'emoji' => '🍎',
            'type' => 'snack',
            'description' => 'فواكه طازجة من السوق المحلي'
        ],
        [
            'id' => 17,
            'name' => 'لبن وتمر',
            'name_ar' => 'لبن وتمر',
            'calories' => 200,
            'protein' => 8,
            'carbs' => 30,
            'fats' => 5,
            'emoji' => '🥛',
            'type' => 'snack',
            'description' => 'وجبة خفيفة مغذية بالتمر واللبن'
        ],
        [
            'id' => 18,
            'name' => 'الزلابية (دونات جزائري)',
            'name_ar' => 'الزلابية',
            'calories' => 220,
            'protein' => 4,
            'carbs' => 28,
            'fats' => 12,
            'emoji' => '🍩',
            'type' => 'snack',
            'description' => 'حلوى جزائرية مقلية مع العسل'
        ],
    ]
];

// دالة للحصول على جميع الوجبات
function getAllMeals($mealsArray) {
    $all = [];
    foreach ($mealsArray as $type => $meals) {
        foreach ($meals as $meal) {
            $all[] = $meal;
        }
    }
    return $all;
}
$allMeals = getAllMeals($algerianMeals);

// ============================================================
// معالجة إضافة وجبة لليوم
// ============================================================
$dailyMeals = [];
$totalCalories = 0;
$totalProtein = 0;
$totalCarbs = 0;
$totalFats = 0;
$selectedDate = date('Y-m-d');

if (isset($_GET['date'])) {
    $selectedDate = $_GET['date'];
}

// جلب وجبات اليوم من قاعدة البيانات
try {
    $stmt = $pdo->prepare("
        SELECT * FROM daily_meals 
        WHERE user_id = :user_id AND meal_date = :date
        ORDER BY meal_type, id
    ");
    $stmt->execute(['user_id' => $userId, 'date' => $selectedDate]);
    $dailyMeals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($dailyMeals as $meal) {
        $totalCalories += $meal['calories'];
        $totalProtein += $meal['protein'];
        $totalCarbs += $meal['carbs'];
        $totalFats += $meal['fats'];
    }
} catch (PDOException $e) {
    // جدول daily_meals قد لا يكون موجوداً بعد
}

// معالجة إضافة وجبة
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_meal'])) {
        $mealId = (int)$_POST['meal_id'];
        $mealType = $_POST['meal_type'] ?? 'lunch';
        
        // البحث عن الوجبة في القائمة
        $selectedMeal = null;
        foreach ($allMeals as $meal) {
            if ($meal['id'] === $mealId) {
                $selectedMeal = $meal;
                break;
            }
        }
        
        if ($selectedMeal) {
            try {
                // التحقق من عدم إضافة نفس الوجبة مرتين في نفس اليوم
                $checkStmt = $pdo->prepare("
                    SELECT id FROM daily_meals 
                    WHERE user_id = :user_id AND meal_date = :date AND meal_id = :meal_id
                ");
                $checkStmt->execute([
                    'user_id' => $userId,
                    'date' => $selectedDate,
                    'meal_id' => $mealId
                ]);
                
                if ($checkStmt->rowCount() == 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO daily_meals (user_id, meal_id, meal_name, meal_type, calories, protein, carbs, fats, emoji, meal_date)
                        VALUES (:user_id, :meal_id, :meal_name, :meal_type, :calories, :protein, :carbs, :fats, :emoji, :date)
                    ");
                    $stmt->execute([
                        'user_id' => $userId,
                        'meal_id' => $mealId,
                        'meal_name' => $selectedMeal['name_ar'],
                        'meal_type' => $mealType,
                        'calories' => $selectedMeal['calories'],
                        'protein' => $selectedMeal['protein'],
                        'carbs' => $selectedMeal['carbs'],
                        'fats' => $selectedMeal['fats'],
                        'emoji' => $selectedMeal['emoji'],
                        'date' => $selectedDate
                    ]);
                    $message = '<div class="alert alert-success">✅ تم إضافة الوجبة بنجاح</div>';
                    
                    // تحديث الإحصائيات المحلية
                    $totalCalories += $selectedMeal['calories'];
                    $totalProtein += $selectedMeal['protein'];
                    $totalCarbs += $selectedMeal['carbs'];
                    $totalFats += $selectedMeal['fats'];
                } else {
                    $message = '<div class="alert alert-warning">⚠️ هذه الوجبة مضافتة مسبقاً</div>';
                }
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">❌ حدث خطأ في إضافة الوجبة</div>';
            }
        }
    } elseif (isset($_POST['remove_meal'])) {
        $dailyMealId = (int)$_POST['daily_meal_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM daily_meals WHERE id = :id AND user_id = :user_id");
            $stmt->execute(['id' => $dailyMealId, 'user_id' => $userId]);
            $message = '<div class="alert alert-success">✅ تم حذف الوجبة</div>';
            
            // تحديث الصفحة لإعادة تحميل البيانات
            header("Location: nutrition.php?date=" . $selectedDate);
            exit();
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">❌ حدث خطأ في حذف الوجبة</div>';
        }
    }
}

// حساب الأهداف اليومية
$dailyGoal = [
    'calories' => 2000,
    'protein' => 150,
    'carbs' => 200,
    'fats' => 70
];

// نسبة الإنجاز
$caloriesPercent = min(100, round(($totalCalories / $dailyGoal['calories']) * 100));
$proteinPercent = min(100, round(($totalProtein / $dailyGoal['protein']) * 100));
$carbsPercent = min(100, round(($totalCarbs / $dailyGoal['carbs']) * 100));
$fatsPercent = min(100, round(($totalFats / $dailyGoal['fats']) * 100));

// الحصول على نوع الوجبة المحدد للتصفية
$filterType = isset($_GET['filter']) ? $_GET['filter'] : 'all';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التغذية | FitArabia</title>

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
            max-width: 800px;
            margin: 0 auto;
            padding: 20px 16px;
        }

        /* Cards */
        .card-nutrition {
            background: #ffffff;
            border-radius: 20px;
            padding: 20px 24px;
            border: 1px solid #eef2f6;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: 0.2s;
        }

        .card-nutrition:hover {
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

        /* Progress */
        .progress-custom {
            height: 8px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-custom .progress-bar-custom {
            height: 100%;
            background: linear-gradient(90deg, #16a34a, #4ade80);
            border-radius: 20px;
            transition: width 0.6s ease;
        }

        .progress-custom .progress-bar-warning {
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
        }

        .progress-custom .progress-bar-danger {
            background: linear-gradient(90deg, #dc2626, #ef4444);
        }

        /* Stat item */
        .stat-nutrition {
            text-align: center;
            padding: 12px;
            background: #f8fafc;
            border-radius: 14px;
        }

        .stat-nutrition .number {
            font-size: 1.8rem;
            font-weight: 900;
            color: #0b1e2b;
        }

        .stat-nutrition .label {
            font-size: 0.75rem;
            color: #94a3b8;
            display: block;
        }

        .stat-nutrition .sub {
            font-size: 0.7rem;
            color: #64748b;
        }

        /* Meal item */
        .meal-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 14px;
            margin-bottom: 8px;
            transition: 0.2s;
            border: 1px solid transparent;
        }

        .meal-item:hover {
            border-color: #e2e8f0;
        }

        .meal-item .emoji {
            font-size: 2rem;
            width: 50px;
            text-align: center;
        }

        .meal-item .info {
            flex: 1;
        }

        .meal-item .info .name {
            font-weight: 600;
            color: #0b1e2b;
            font-size: 0.95rem;
        }

        .meal-item .info .desc {
            color: #94a3b8;
            font-size: 0.75rem;
        }

        .meal-item .calories {
            font-weight: 700;
            color: #2d8f47;
            font-size: 1rem;
            min-width: 60px;
            text-align: left;
        }

        .meal-item .remove-btn {
            background: #fef2f2;
            border: none;
            color: #dc2626;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            transition: 0.2s;
        }

        .meal-item .remove-btn:hover {
            background: #fee2e2;
        }

        .btn-add-meal {
            background: #2d8f47;
            border: none;
            border-radius: 14px;
            padding: 8px 16px;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            transition: 0.2s;
            width: 100%;
        }

        .btn-add-meal:hover {
            background: #1f7a3a;
        }

        .btn-add-meal i {
            margin-left: 6px;
        }

        /* Filter buttons */
        .filter-btn {
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.8rem;
            font-weight: 500;
            color: #64748b;
            transition: 0.2s;
            cursor: pointer;
        }

        .filter-btn.active {
            background: #2d8f47;
            border-color: #2d8f47;
            color: white;
        }

        .filter-btn:hover {
            border-color: #2d8f47;
        }

        .meal-type-badge {
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            background: #e2e8f0;
            color: #475569;
        }

        .meal-type-badge.breakfast { background: #fef3c7; color: #d97706; }
        .meal-type-badge.lunch { background: #dbeafe; color: #2563eb; }
        .meal-type-badge.dinner { background: #e0e7ff; color: #4f46e5; }
        .meal-type-badge.snack { background: #fce4ec; color: #dc2626; }

        /* Date navigator */
        .date-nav {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .date-nav .date-display {
            font-weight: 700;
            font-size: 1.1rem;
            color: #0b1e2b;
            min-width: 160px;
            text-align: center;
        }

        .date-nav .nav-btn {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            text-decoration: none;
            transition: 0.2s;
        }

        .date-nav .nav-btn:hover {
            background: #2d8f47;
            border-color: #2d8f47;
            color: white;
        }

        .date-nav .today-btn {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.8rem;
            color: #475569;
            text-decoration: none;
            transition: 0.2s;
        }

        .date-nav .today-btn:hover {
            background: #f1f5f9;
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

        .modal-meal-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: 0.2s;
            border: 2px solid transparent;
        }

        .modal-meal-item:hover {
            border-color: #2d8f47;
            background: #f0fdf4;
        }

        .modal-meal-item .emoji {
            font-size: 1.8rem;
        }

        .modal-meal-item .info {
            flex: 1;
        }

        .modal-meal-item .info .name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .modal-meal-item .info .desc {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .modal-meal-item .cal {
            font-weight: 700;
            color: #2d8f47;
            font-size: 0.85rem;
        }

        .modal-close {
            background: #f1f5f9;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: #475569;
            width: 100%;
            margin-top: 12px;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .header {
                padding: 12px 16px;
            }
            .container-custom {
                padding: 12px;
            }
            .card-nutrition {
                padding: 16px;
            }
            .stat-nutrition .number {
                font-size: 1.4rem;
            }
            .meal-item {
                padding: 10px 12px;
            }
            .meal-item .emoji {
                font-size: 1.5rem;
                width: 40px;
            }
        }
    </style>
</head>

<body>

    <!-- Header -->
    <div class="header">
        <div class="brand">
            <div class="icon">💪</div>
            <div>
                <h5>FitArabia</h5>
                <small>🍎 التغذية</small>
            </div>
        </div>
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-right"></i> رجوع
        </a>
    </div>

    <div class="container-custom">

        <!-- رسائل -->
        <?= $message ?>

        <!-- Date Navigator -->
        <div class="date-nav">
            <a href="?date=<?= date('Y-m-d', strtotime($selectedDate . ' -1 day')) ?>" class="nav-btn">
                <i class="fas fa-chevron-right"></i>
            </a>
            <span class="date-display">
                <?php
                $dateObj = new DateTime($selectedDate);
                $today = new DateTime();
                $diff = $today->diff($dateObj)->days;
                if ($selectedDate === date('Y-m-d')) {
                    echo '📅 اليوم - ' . $dateObj->format('d M Y');
                } elseif ($diff == 1 && $selectedDate < date('Y-m-d')) {
                    echo '📅 أمس - ' . $dateObj->format('d M Y');
                } elseif ($diff == 1 && $selectedDate > date('Y-m-d')) {
                    echo '📅 غداً - ' . $dateObj->format('d M Y');
                } else {
                    echo '📅 ' . $dateObj->format('d M Y');
                }
                ?>
            </span>
            <a href="?date=<?= date('Y-m-d', strtotime($selectedDate . ' +1 day')) ?>" class="nav-btn">
                <i class="fas fa-chevron-left"></i>
            </a>
            <a href="?date=<?= date('Y-m-d') ?>" class="today-btn">اليوم</a>
        </div>

        <!-- Daily Summary -->
        <div class="card-nutrition">
            <div class="card-title">
                <i class="fas fa-chart-pie"></i> ملخص اليوم
            </div>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="stat-nutrition">
                        <div class="number" style="color: #2d8f47;"><?= $totalCalories ?></div>
                        <span class="label">سعرات حرارية</span>
                        <span class="sub">من <?= $dailyGoal['calories'] ?></span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-nutrition">
                        <div class="number" style="color: #2563eb;"><?= $totalProtein ?>g</div>
                        <span class="label">بروتين</span>
                        <span class="sub">من <?= $dailyGoal['protein'] ?>g</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-nutrition">
                        <div class="number" style="color: #f59e0b;"><?= $totalCarbs ?>g</div>
                        <span class="label">كربوهيدرات</span>
                        <span class="sub">من <?= $dailyGoal['carbs'] ?>g</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-nutrition">
                        <div class="number" style="color: #ef4444;"><?= $totalFats ?>g</div>
                        <span class="label">دهون</span>
                        <span class="sub">من <?= $dailyGoal['fats'] ?>g</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Bars -->
        <div class="card-nutrition">
            <div class="card-title">
                <i class="fas fa-tachometer-alt"></i> التقدم اليومي
            </div>
            <div class="mb-2">
                <div class="d-flex justify-content-between">
                    <span style="font-size:0.85rem;">🔥 السعرات</span>
                    <span style="font-size:0.85rem; font-weight:600;"><?= $caloriesPercent ?>%</span>
                </div>
                <div class="progress-custom">
                    <div class="progress-bar-custom <?= $caloriesPercent > 90 ? 'progress-bar-danger' : ($caloriesPercent > 70 ? 'progress-bar-warning' : '') ?>" 
                         style="width: <?= $caloriesPercent ?>%;"></div>
                </div>
            </div>
            <div class="mb-2">
                <div class="d-flex justify-content-between">
                    <span style="font-size:0.85rem;">💪 البروتين</span>
                    <span style="font-size:0.85rem; font-weight:600;"><?= $proteinPercent ?>%</span>
                </div>
                <div class="progress-custom">
                    <div class="progress-bar-custom" style="width: <?= $proteinPercent ?>%;"></div>
                </div>
            </div>
            <div class="mb-2">
                <div class="d-flex justify-content-between">
                    <span style="font-size:0.85rem;">🌾 الكربوهيدرات</span>
                    <span style="font-size:0.85rem; font-weight:600;"><?= $carbsPercent ?>%</span>
                </div>
                <div class="progress-custom">
                    <div class="progress-bar-custom" style="width: <?= $carbsPercent ?>%;"></div>
                </div>
            </div>
            <div>
                <div class="d-flex justify-content-between">
                    <span style="font-size:0.85rem;">🧈 الدهون</span>
                    <span style="font-size:0.85rem; font-weight:600;"><?= $fatsPercent ?>%</span>
                </div>
                <div class="progress-custom">
                    <div class="progress-bar-custom <?= $fatsPercent > 90 ? 'progress-bar-danger' : ($fatsPercent > 70 ? 'progress-bar-warning' : '') ?>" 
                         style="width: <?= $fatsPercent ?>%;"></div>
                </div>
            </div>
        </div>

        <!-- وجبات اليوم -->
        <div class="card-nutrition">
            <div class="card-title">
                <i class="fas fa-utensils"></i> وجبات اليوم
                <span class="badge bg-success rounded-pill ms-auto"><?= count($dailyMeals) ?> وجبة</span>
            </div>

            <?php if (empty($dailyMeals)): ?>
                <div class="text-center py-4">
                    <span style="font-size: 3rem;">🍽️</span>
                    <p style="color: #94a3b8; margin-top: 8px;">لم تقم بإضافة أي وجبة اليوم</p>
                    <button class="btn-add-meal" onclick="openModal()">
                        <i class="fas fa-plus-circle"></i> أضف وجبة
                    </button>
                </div>
            <?php else: ?>
                <?php 
                $mealTypeLabels = [
                    'breakfast' => '🍳 الإفطار',
                    'lunch' => '🍲 الغداء',
                    'dinner' => '🌙 العشاء',
                    'snack' => '🍪 وجبة خفيفة'
                ];
                foreach (['breakfast', 'lunch', 'dinner', 'snack'] as $type):
                    $typeMeals = array_filter($dailyMeals, fn($m) => $m['meal_type'] === $type);
                    if (empty($typeMeals)) continue;
                ?>
                <div style="margin-bottom: 12px;">
                    <div style="font-weight:600; color:#0b1e2b; font-size:0.9rem; margin-bottom:6px;">
                        <?= $mealTypeLabels[$type] ?? $type ?>
                    </div>
                    <?php foreach ($typeMeals as $meal): ?>
                    <div class="meal-item">
                        <span class="emoji"><?= htmlspecialchars($meal['emoji'] ?? '🍽️') ?></span>
                        <div class="info">
                            <div class="name"><?= htmlspecialchars($meal['meal_name']) ?></div>
                            <div class="desc">
                                بروتين <?= $meal['protein'] ?>g · كارب <?= $meal['carbs'] ?>g · دهون <?= $meal['fats'] ?>g
                            </div>
                        </div>
                        <div class="calories"><?= $meal['calories'] ?> سعرة</div>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="daily_meal_id" value="<?= $meal['id'] ?>">
                            <button type="submit" name="remove_meal" class="remove-btn" title="حذف">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                
                <button class="btn-add-meal" onclick="openModal()">
                    <i class="fas fa-plus-circle"></i> أضف وجبة أخرى
                </button>
            <?php endif; ?>
        </div>

        <!-- نصائح -->
        <div class="card-nutrition" style="border-color: #bbf7d0; background: #f0fdf4;">
            <div class="card-title" style="color: #16a34a;">
                <i class="fas fa-lightbulb"></i> نصائح غذائية جزائرية
            </div>
            <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.9rem; color: #1e293b;">
                <li style="padding: 4px 0;">🥗 • أضف السلطة الخضراء مع زيت الزيتون إلى وجباتك</li>
                <li style="padding: 4px 0;">🫘 • الحمص والعدس غنيان بالبروتين والألياف</li>
                <li style="padding: 4px 0;">🐟 • السمك المشوي مفيد لصحة القلب والدماغ</li>
                <li style="padding: 4px 0;">🌿 • استخدم التوابل الجزائرية (الكمون، الفلفل، الكزبرة)</li>
                <li style="padding: 4px 0;">💧 • اشرب 2-3 لتر من الماء يومياً</li>
            </ul>
        </div>

    </div>

    <!-- Modal إضافة وجبة -->
    <div class="modal-overlay" id="addMealModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title">🍽️ إضافة وجبة</div>

            <?php
            $mealTypes = [
                'breakfast' => '🍳 الإفطار',
                'lunch' => '🍲 الغداء',
                'dinner' => '🌙 العشاء',
                'snack' => '🍪 وجبة خفيفة'
            ];
            foreach ($mealTypes as $typeKey => $typeLabel):
            ?>
            <div style="margin-bottom: 16px;">
                <div style="font-weight:600; font-size:0.9rem; color:#0b1e2b; margin-bottom:6px;"><?= $typeLabel ?></div>
                <?php foreach ($algerianMeals[$typeKey] as $meal): ?>
                <form method="POST" action="">
                    <input type="hidden" name="meal_id" value="<?= $meal['id'] ?>">
                    <input type="hidden" name="meal_type" value="<?= $typeKey ?>">
                    <button type="submit" name="add_meal" class="modal-meal-item" style="width:100%; text-align:right; background:none; border:none;">
                        <span class="emoji"><?= $meal['emoji'] ?></span>
                        <div class="info">
                            <div class="name"><?= $meal['name_ar'] ?></div>
                            <div class="desc"><?= $meal['description'] ?></div>
                        </div>
                        <div class="cal"><?= $meal['calories'] ?> سعرة</div>
                    </button>
                </form>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <button class="modal-close" onclick="closeModal()">إغلاق</button>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('addMealModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('addMealModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('addMealModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>