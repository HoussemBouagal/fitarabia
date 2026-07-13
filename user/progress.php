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
// جلب بيانات التقدم من قاعدة البيانات
// ============================================================
$progressData = [];
$weightHistory = [];
$fitnessHistory = [];

try {
    // جلب سجل التقدم
    $stmt = $pdo->prepare("
        SELECT * FROM user_progress 
        WHERE user_id = :user_id 
        ORDER BY date DESC 
        LIMIT 30
    ");
    $stmt->execute(['user_id' => $userId]);
    $progressData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب تاريخ الوزن للرسم البياني (آخر 7 أيام)
    $stmt = $pdo->prepare("
        SELECT date, weight, body_fat_percentage, muscle_mass 
        FROM user_progress 
        WHERE user_id = :user_id 
        AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ORDER BY date ASC
    ");
    $stmt->execute(['user_id' => $userId]);
    $weightHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب تاريخ مستوى اللياقة
    $stmt = $pdo->prepare("
        SELECT date, weight, body_fat_percentage, muscle_mass, bmi
        FROM user_progress 
        WHERE user_id = :user_id 
        AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ORDER BY date ASC
    ");
    $stmt->execute(['user_id' => $userId]);
    $fitnessHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // جدول user_progress قد لا يكون موجوداً
}

// ============================================================
// معالجة إضافة قياس جديد
// ============================================================
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_progress'])) {
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $bodyFat = !empty($_POST['body_fat']) ? (float)$_POST['body_fat'] : null;
    $muscleMass = !empty($_POST['muscle_mass']) ? (float)$_POST['muscle_mass'] : null;
    $notes = trim($_POST['notes'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    
    // حساب BMI
    $height = $user['height'] ?? 0;
    $bmi = ($weight && $height) ? round($weight / (($height/100) * ($height/100)), 1) : null;
    
    try {
        // التحقق من وجود قياس في نفس التاريخ
        $checkStmt = $pdo->prepare("
            SELECT id FROM user_progress 
            WHERE user_id = :user_id AND date = :date
        ");
        $checkStmt->execute(['user_id' => $userId, 'date' => $date]);
        
        if ($checkStmt->rowCount() > 0) {
            // تحديث القياس الموجود
            $stmt = $pdo->prepare("
                UPDATE user_progress 
                SET weight = :weight, 
                    body_fat_percentage = :body_fat, 
                    muscle_mass = :muscle_mass, 
                    bmi = :bmi, 
                    notes = :notes,
                    updated_at = NOW()
                WHERE user_id = :user_id AND date = :date
            ");
        } else {
            // إدراج قياس جديد
            $stmt = $pdo->prepare("
                INSERT INTO user_progress (user_id, date, weight, body_fat_percentage, muscle_mass, bmi, notes)
                VALUES (:user_id, :date, :weight, :body_fat, :muscle_mass, :bmi, :notes)
            ");
        }
        
        $stmt->execute([
            'user_id' => $userId,
            'date' => $date,
            'weight' => $weight,
            'body_fat' => $bodyFat,
            'muscle_mass' => $muscleMass,
            'bmi' => $bmi,
            'notes' => $notes
        ]);
        
        // تحديث الوزن الحالي في جدول users
        if ($weight) {
            $updateUser = $pdo->prepare("UPDATE users SET current_weight = :weight WHERE id = :id");
            $updateUser->execute(['weight' => $weight, 'id' => $userId]);
            $user['current_weight'] = $weight;
        }
        
        $message = '<div class="alert alert-success">✅ تم تسجيل القياس بنجاح</div>';
        
        // تحديث البيانات المعروضة
        header("Location: progress.php?success=1");
        exit();
        
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">❌ حدث خطأ في تسجيل القياس: ' . $e->getMessage() . '</div>';
    }
}

// ============================================================
// معالجة حذف قياس
// ============================================================
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $progressId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM user_progress WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $progressId, 'user_id' => $userId]);
        $message = '<div class="alert alert-success">✅ تم حذف القياس بنجاح</div>';
        header("Location: progress.php?deleted=1");
        exit();
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">❌ حدث خطأ في حذف القياس</div>';
    }
}

// حساب الإحصائيات
$latestWeight = $user['current_weight'] ?? 0;
$targetWeight = $user['target_weight'] ?? 0;
$initialWeight = !empty($progressData) ? end($progressData)['weight'] ?? $latestWeight : $latestWeight;
$weightChange = $initialWeight - $latestWeight;
$weightProgress = $initialWeight > 0 ? round((($initialWeight - $latestWeight) / $initialWeight) * 100, 1) : 0;

// الحصول على آخر قياس
$lastMeasurement = !empty($progressData) ? $progressData[0] : null;

// تجهيز البيانات للرسوم البيانية
$chartDates = array_reverse(array_column($weightHistory, 'date'));
$chartWeights = array_reverse(array_column($weightHistory, 'weight'));
$chartBodyFat = array_reverse(array_column($weightHistory, 'body_fat_percentage'));
$chartMuscle = array_reverse(array_column($weightHistory, 'muscle_mass'));

// تنسيق التواريخ للعرض
$chartLabels = array_map(function($date) {
    return date('d M', strtotime($date));
}, $chartDates);

// جلب إحصائيات التمارين
try {
    $workoutStats = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(duration_minutes) as total_minutes,
            SUM(calories_burned) as total_calories,
            COUNT(CASE WHEN DATE(completed_at) = CURDATE() THEN 1 END) as today
        FROM user_workouts 
        WHERE user_id = :user_id AND is_completed = 1
    ");
    $workoutStats->execute(['user_id' => $userId]);
    $stats = $workoutStats->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total' => 0, 'total_minutes' => 0, 'total_calories' => 0, 'today' => 0];
}

// حساب الأيام المتتالية
$streak = $user['streak'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقدم | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .card-progress {
            background: #ffffff;
            border-radius: 20px;
            padding: 20px 24px;
            border: 1px solid #eef2f6;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: 0.2s;
        }

        .card-progress:hover {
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

        .stat-big {
            text-align: center;
            padding: 16px;
            background: #f8fafc;
            border-radius: 14px;
        }

        .stat-big .number {
            font-size: 2.2rem;
            font-weight: 900;
            color: #0b1e2b;
        }

        .stat-big .label {
            font-size: 0.8rem;
            color: #94a3b8;
            display: block;
        }

        .stat-big .change {
            font-size: 0.8rem;
            font-weight: 600;
        }

        .stat-big .change.positive { color: #16a34a; }
        .stat-big .change.negative { color: #dc2626; }

        .progress-arrow {
            font-size: 1.2rem;
        }

        .chart-container {
            position: relative;
            height: 200px;
        }

        .btn-add {
            background: #2d8f47;
            border: none;
            border-radius: 14px;
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-add:hover {
            background: #1f7a3a;
            color: white;
        }

        .btn-add i {
            margin-left: 6px;
        }

        .btn-delete {
            background: #fef2f2;
            border: none;
            color: #dc2626;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            transition: 0.2s;
            cursor: pointer;
        }

        .btn-delete:hover {
            background: #fee2e2;
        }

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
            max-width: 450px;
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

        .modal-box .form-control {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 10px 14px;
            font-size: 0.9rem;
        }

        .modal-box .form-control:focus {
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

        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-item .date {
            font-weight: 600;
            color: #0b1e2b;
            font-size: 0.9rem;
            min-width: 100px;
        }

        .history-item .values {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .history-item .values span {
            font-size: 0.85rem;
            color: #475569;
        }

        .history-item .values .val {
            font-weight: 600;
            color: #0b1e2b;
        }

        .empty-state {
            text-align: center;
            padding: 30px 0;
        }

        .empty-state .emoji {
            font-size: 4rem;
            display: block;
        }

        .empty-state p {
            color: #94a3b8;
            margin-top: 8px;
        }

        .badge-goal {
            background: #fef3c7;
            color: #d97706;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .badge-achieved {
            background: #dbeafe;
            color: #2563eb;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .header {
                padding: 12px 16px;
            }
            .container-custom {
                padding: 12px;
            }
            .card-progress {
                padding: 16px;
            }
            .stat-big .number {
                font-size: 1.6rem;
            }
            .history-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            .history-item .values {
                gap: 10px;
            }
            .modal-box {
                padding: 20px 16px;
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
                <small>📈 التقدم</small>
            </div>
        </div>
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-right"></i> رجوع
        </a>
    </div>

    <div class="container-custom">

        <?= $message ?>

        <!-- Stats Overview -->
        <div class="card-progress">
            <div class="card-title">
                <i class="fas fa-chart-simple"></i> نظرة عامة
            </div>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="stat-big">
                        <div class="number"><?= $latestWeight ?: '-' ?></div>
                        <span class="label">الوزن الحالي (كجم)</span>
                        <?php if ($weightChange != 0): ?>
                        <span class="change <?= $weightChange > 0 ? 'positive' : 'negative' ?>">
                            <?= $weightChange > 0 ? '↓' : '↑' ?> <?= abs($weightChange) ?> كجم
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-big">
                        <div class="number"><?= $targetWeight ?: '-' ?></div>
                        <span class="label">الوزن المستهدف</span>
                        <?php if ($latestWeight && $targetWeight): ?>
                        <span class="change <?= $latestWeight <= $targetWeight ? 'positive' : 'negative' ?>">
                            <?= round(abs($latestWeight - $targetWeight), 1) ?> كجم متبقي
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-big">
                        <div class="number"><?= $stats['total'] ?? 0 ?></div>
                        <span class="label">إجمالي التمارين</span>
                        <span class="change positive"><?= $stats['today'] ?? 0 ?> اليوم</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-big">
                        <div class="number"><?= $streak ?> 🔥</div>
                        <span class="label">أيام متتالية</span>
                        <span class="change positive">استمرار</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weight Chart -->
        <div class="card-progress">
            <div class="card-title">
                <i class="fas fa-chart-line"></i> تطور الوزن
                <span class="badge bg-secondary rounded-pill ms-auto">آخر 30 يوماً</span>
            </div>
            <?php if (empty($chartWeights)): ?>
                <div class="empty-state">
                    <span class="emoji">📊</span>
                    <p>لا توجد بيانات كافية لعرض الرسم البياني</p>
                    <p style="font-size:0.8rem;">قم بإضافة قياساتك اليومية لمشاهدة التقدم</p>
                </div>
            <?php else: ?>
                <div class="chart-container">
                    <canvas id="weightChart"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Body Fat & Muscle Chart -->
        <div class="card-progress">
            <div class="card-title">
                <i class="fas fa-chart-bar"></i> نسبة الدهون والعضلات
            </div>
            <?php if (empty($chartBodyFat) && empty($chartMuscle)): ?>
                <div class="empty-state">
                    <span class="emoji">📊</span>
                    <p>أضف قياسات نسبة الدهون والعضلات</p>
                </div>
            <?php else: ?>
                <div class="chart-container">
                    <canvas id="bodyChart"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add Measurement -->
        <div class="card-progress" style="border-color: #bbf7d0; background: #f0fdf4;">
            <div class="card-title" style="color: #16a34a;">
                <i class="fas fa-plus-circle"></i> تسجيل قياس جديد
            </div>
            <button class="btn-add w-100" onclick="openModal()">
                <i class="fas fa-plus-circle"></i> إضافة قياس اليوم
            </button>
        </div>

        <!-- History -->
        <div class="card-progress">
            <div class="card-title">
                <i class="fas fa-history"></i> سجل القياسات
                <span class="badge bg-secondary rounded-pill ms-auto"><?= count($progressData) ?> قياس</span>
            </div>

            <?php if (empty($progressData)): ?>
                <div class="empty-state">
                    <span class="emoji">📋</span>
                    <p>لا توجد قياسات مسجلة بعد</p>
                    <p style="font-size:0.8rem;">ابدأ بتسجيل أول قياس لك اليوم</p>
                </div>
            <?php else: ?>
                <?php foreach ($progressData as $record): ?>
                <div class="history-item">
                    <div class="date">
                        <?= date('d M Y', strtotime($record['date'])) ?>
                        <?php if ($record['date'] === date('Y-m-d')): ?>
                        <span class="badge bg-success" style="font-size:0.6rem;">اليوم</span>
                        <?php endif; ?>
                    </div>
                    <div class="values">
                        <span>⚖️ الوزن: <span class="val"><?= $record['weight'] ?? '-' ?> كجم</span></span>
                        <?php if ($record['body_fat_percentage']): ?>
                        <span>🧬 دهون: <span class="val"><?= $record['body_fat_percentage'] ?>%</span></span>
                        <?php endif; ?>
                        <?php if ($record['muscle_mass']): ?>
                        <span>💪 عضلات: <span class="val"><?= $record['muscle_mass'] ?> كجم</span></span>
                        <?php endif; ?>
                        <?php if ($record['bmi']): ?>
                        <span>📊 BMI: <span class="val"><?= $record['bmi'] ?></span></span>
                        <?php endif; ?>
                    </div>
                    <a href="?delete=1&id=<?= $record['id'] ?>" class="btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا القياس؟')">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Tips -->
        <div class="card-progress" style="border-color: #bbf7d0; background: #f0fdf4;">
            <div class="card-title" style="color: #16a34a;">
                <i class="fas fa-lightbulb"></i> نصائح لتحسين التقدم
            </div>
            <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.9rem; color: #1e293b;">
                <li style="padding: 4px 0;">📝 • سجل قياساتك يومياً في نفس الوقت</li>
                <li style="padding: 4px 0;">🥗 • حافظ على نظام غذائي متوازن</li>
                <li style="padding: 4px 0;">💧 • اشرب كمية كافية من الماء</li>
                <li style="padding: 4px 0;">😴 • احصل على 7-8 ساعات نوم يومياً</li>
                <li style="padding: 4px 0;">🏋️ • التزم بجدول التمارين بانتظام</li>
            </ul>
        </div>

    </div>

    <!-- Modal إضافة قياس -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title">📝 تسجيل قياس جديد</div>

            <form method="POST" action="">
                <input type="hidden" name="add_progress" value="1">

                <div class="mb-3">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">الوزن (كجم)</label>
                    <input type="number" name="weight" class="form-control" step="0.1" 
                           placeholder="مثال: 78.5" value="<?= $latestWeight ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">نسبة الدهون (%)</label>
                    <input type="number" name="body_fat" class="form-control" step="0.1" 
                           placeholder="مثال: 18.5">
                </div>

                <div class="mb-3">
                    <label class="form-label">الكتلة العضلية (كجم)</label>
                    <input type="number" name="muscle_mass" class="form-control" step="0.1" 
                           placeholder="مثال: 35.2">
                </div>

                <div class="mb-3">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="notes" class="form-control" 
                           placeholder="أي ملاحظات إضافية">
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal
        function openModal() {
            document.getElementById('addModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('addModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // ============================================================
        // Charts
        // ============================================================
        <?php if (!empty($chartWeights)): ?>
        // Weight Chart
        const weightCtx = document.getElementById('weightChart').getContext('2d');
        new Chart(weightCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'الوزن (كجم)',
                    data: <?= json_encode($chartWeights) ?>,
                    borderColor: '#2d8f47',
                    backgroundColor: 'rgba(45, 143, 71, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointBackgroundColor: '#2d8f47',
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: '#64748b',
                            font: { family: 'Tajawal' }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: { color: '#64748b' },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        ticks: { color: '#64748b' },
                        grid: { display: false }
                    }
                }
            }
        });
        <?php endif; ?>

        <?php if (!empty($chartBodyFat) || !empty($chartMuscle)): ?>
        // Body Fat & Muscle Chart
        const bodyCtx = document.getElementById('bodyChart').getContext('2d');
        new Chart(bodyCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [
                    <?php if (!empty(array_filter($chartBodyFat))): ?>
                    {
                        label: 'نسبة الدهون (%)',
                        data: <?= json_encode($chartBodyFat) ?>,
                        borderColor: '#dc2626',
                        backgroundColor: 'rgba(220, 38, 38, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#dc2626',
                        pointRadius: 3
                    },
                    <?php endif; ?>
                    <?php if (!empty(array_filter($chartMuscle))): ?>
                    {
                        label: 'الكتلة العضلية (كجم)',
                        data: <?= json_encode($chartMuscle) ?>,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#2563eb',
                        pointRadius: 3
                    }
                    <?php endif; ?>
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: '#64748b',
                            font: { family: 'Tajawal' }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: { color: '#64748b' },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        ticks: { color: '#64748b' },
                        grid: { display: false }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>