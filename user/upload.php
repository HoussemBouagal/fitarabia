<?php
session_start();
require_once '../config/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];

// جلب بيانات المستخدم
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Fetch user error: " . $e->getMessage());
    $user = null;
}

// ============================================================
// إعدادات Gemini API
// ============================================================
define('GEMINI_API_KEY', 'AIzaSyDp_6k5LKBojLcCjRlM9f2jKp4LQnX9wZ8'); // استخدم مفتاحك الحقيقي
define('GEMINI_MODEL', 'gemini-2.0-flash-exp'); // نموذج يدعم الصور
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent');

// ============================================================
// دوال مساعدة
// ============================================================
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

function buildUserContext($user) {
    if (!$user) return null;
    
    $context = [];
    if (!empty($user['full_name'])) $context['name'] = $user['full_name'];
    if (!empty($user['birth_date'])) $context['age'] = calculateAge($user['birth_date']);
    if (!empty($user['gender'])) $context['gender'] = $user['gender'];
    if (!empty($user['height'])) $context['height'] = (float)$user['height'];
    if (!empty($user['current_weight'])) $context['weight'] = (float)$user['current_weight'];
    if (!empty($user['target_weight'])) $context['targetWeight'] = (float)$user['target_weight'];
    if (!empty($user['fitness_goal'])) $context['goal'] = $user['fitness_goal'];
    if (!empty($user['fitness_level'])) $context['fitnessLevel'] = $user['fitness_level'];
    if (!empty($user['injuries'])) $context['injuries'] = $user['injuries'];
    if (!empty($user['workout_days'])) $context['workoutDays'] = $user['workout_days'];
    if (!empty($user['available_equipment'])) $context['availableEquipment'] = $user['available_equipment'];
    if (!empty($user['experience'])) $context['experience'] = $user['experience'];
    
    return $context;
}

// ============================================================
// معالجة تحليل الصورة
// ============================================================
$analysisResult = '';
$error = '';
$showResult = false;
$userContext = buildUserContext($user);
$hasBasicData = !empty($user['height']) && !empty($user['current_weight']);

// ============================================================
// ✅ دالة تحليل الصورة مع Gemini API - النسخة المُصلحة
// ============================================================
function analyzeBodyWithGemini($imageBase64, $userContext, $analysisType = 'full') {
    $apiKey = GEMINI_API_KEY;
    $url = GEMINI_API_URL . "?key=" . $apiKey;
    
    // ✅ بناء السياق للمستخدم
    $userInfo = "";
    if ($userContext) {
        if (!empty($userContext['height'])) {
            $userInfo .= "- الطول: " . $userContext['height'] . " سم\n";
        }
        if (!empty($userContext['weight'])) {
            $userInfo .= "- الوزن الحالي: " . $userContext['weight'] . " كجم\n";
        }
        if (!empty($userContext['targetWeight'])) {
            $userInfo .= "- الوزن المستهدف: " . $userContext['targetWeight'] . " كجم\n";
        }
        if (!empty($userContext['age'])) {
            $userInfo .= "- العمر: " . $userContext['age'] . " سنة\n";
        }
        if (!empty($userContext['gender'])) {
            $genderMap = ['male' => 'ذكر', 'female' => 'أنثى'];
            $userInfo .= "- الجنس: " . ($genderMap[$userContext['gender']] ?? $userContext['gender']) . "\n";
        }
        if (!empty($userContext['goal'])) {
            $goalMap = [
                'weight_loss' => 'خسارة وزن',
                'muscle_gain' => 'بناء عضلات',
                'fitness' => 'لياقة عامة',
                'health' => 'تحسين الصحة',
                'performance' => 'تحسين الأداء الرياضي'
            ];
            $userInfo .= "- الهدف الرياضي: " . ($goalMap[$userContext['goal']] ?? $userContext['goal']) . "\n";
        }
        if (!empty($userContext['fitnessLevel'])) {
            $levelMap = [
                'beginner' => 'مبتدئ',
                'intermediate' => 'متوسط',
                'advanced' => 'متقدم'
            ];
            $userInfo .= "- مستوى اللياقة: " . ($levelMap[$userContext['fitnessLevel']] ?? $userContext['fitnessLevel']) . "\n";
        }
    }
    
    $analysisTypes = [
        'full' => 'تحليل كامل للجسم',
        'bodyFat' => 'تقدير نسبة الدهون',
        'muscleMass' => 'تقدير الكتلة العضلية',
        'posture' => 'تحليل وضعية الجسم'
    ];
    
    $typeLabel = $analysisTypes[$analysisType] ?? 'تحليل كامل للجسم';
    
    // ✅ بناء الـ Prompt بشكل احترافي
    $prompt = "أنت خبير في تحليل الجسم واللياقة البدنية والتغذية.\n\n";
    $prompt .= "قم بتحليل صورة المستخدم وتقديم تقييم مفصل ودقيق.\n\n";
    $prompt .= "📋 معلومات المستخدم للاستخدام الداخلي:\n" . $userInfo . "\n";
    $prompt .= "🔍 نوع التحليل المطلوب: " . $typeLabel . "\n\n";
    $prompt .= "✅ المطلوب منك:\n";
    $prompt .= "1. تحليل شكل الجسم وتقدير النسب (دهون، عضلات، توزيع الوزن)\n";
    $prompt .= "2. تقديم تقييم شامل للحالة البدنية\n";
    $prompt .= "3. نصائح عملية ومخصصة حسب الهدف الرياضي\n";
    $prompt .= "4. تقديرات رقمية حيثما أمكن (نسبة الدهون التقريبية، مؤشر كتلة الجسم)\n\n";
    $prompt .= "📝 تعليمات الإخراج:\n";
    $prompt .= "- استخدم الإيموجي المناسب لكل قسم\n";
    $prompt .= "- نظم الإجابة بشكل احترافي مع عناوين\n";
    $prompt .= "- قدم النصائح بشكل عملي وقابل للتنفيذ\n";
    $prompt .= "- لا تذكر الوزن أو الطول في الرد، استخدمها فقط للتقدير الداخلي\n";
    $prompt .= "- اكتب باللغة العربية الفصحى\n\n";
    $prompt .= "ابدأ التحليل الآن:";
    
    // ✅ بناء البيانات للإرسال إلى Gemini API
    $contents = [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $prompt],
                [
                    'inline_data' => [
                        'mime_type' => 'image/jpeg',
                        'data' => $imageBase64
                    ]
                ]
            ]
        ]
    ];
    
    $data = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 2048,
        ],
        'safetySettings' => [
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE']
        ]
    ];
    
    // ✅ تسجيل للتصحيح
    error_log("📤 Sending request to Gemini API");
    error_log("📊 Analysis type: " . $analysisType);
    error_log("📏 Image data length: " . strlen($imageBase64));
    error_log("📝 Prompt length: " . strlen($prompt));
    
    // ✅ إرسال الطلب
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // ✅ تسجيل الاستجابة للتصحيح
    error_log("📥 Response HTTP Code: " . $httpCode);
    
    if ($curlError) {
        error_log("❌ CURL Error: " . $curlError);
        return null;
    }
    
    if ($httpCode !== 200) {
        error_log("❌ HTTP Error: " . $httpCode);
        error_log("❌ Response: " . substr($response, 0, 500));
        return null;
    }
    
    $result = json_decode($response, true);
    
    if (!$result) {
        error_log("❌ Failed to decode JSON response");
        return null;
    }
    
    // ✅ محاولة استخراج النص من الاستجابة
    $text = null;
    
    // صيغة Gemini 2.0
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $text = trim($result['candidates'][0]['content']['parts'][0]['text']);
    }
    // صيغة بديلة
    elseif (isset($result['candidates'][0]['output'])) {
        $text = trim($result['candidates'][0]['output']);
    }
    // صيغة Gemini Pro
    elseif (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $text = trim($result['candidates'][0]['content']['parts'][0]['text']);
    }
    
    if ($text) {
        error_log("✅ Analysis successful, response length: " . strlen($text));
        return $text;
    }
    
    error_log("❌ No text found in response");
    error_log("❌ Response structure: " . json_encode(array_keys($result ?? [])));
    return null;
}

// ============================================================
// معالجة طلب التحليل
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['analyze'])) {
    $analysisType = $_POST['analysis_type'] ?? 'full';
    $imageData = $_POST['image_data'] ?? '';
    
    error_log("🔍 Analysis request received");
    error_log("📊 Analysis type: " . $analysisType);
    error_log("📏 Image data length: " . strlen($imageData));
    
    if (empty($imageData)) {
        $error = 'الرجاء اختيار صورة أولاً';
        error_log("❌ Error: " . $error);
    } elseif (!$hasBasicData) {
        $error = 'الرجاء إكمال بيانات الطول والوزن في الملف الشخصي';
        error_log("❌ Error: " . $error);
    } elseif (strlen($imageData) < 1000) {
        $error = 'الصورة صغيرة جداً، الرجاء اختيار صورة أوضح';
        error_log("❌ Error: Image too small: " . strlen($imageData));
    } else {
        error_log("✅ Starting analysis with Gemini...");
        $result = analyzeBodyWithGemini($imageData, $userContext, $analysisType);
        
        if ($result) {
            $analysisResult = $result;
            $showResult = true;
            error_log("✅ Analysis completed successfully");
        } else {
            $error = 'حدث خطأ في تحليل الصورة. تأكد من صحة الصورة وحاول مرة أخرى.';
            error_log("❌ Error: Analysis failed");
        }
    }
}

// ============================================================
// الترجمات
// ============================================================
$levelLabels = [
    'beginner' => 'مبتدئ',
    'intermediate' => 'متوسط',
    'advanced' => 'متقدم'
];
$userLevel = $levelLabels[$user['fitness_level'] ?? 'beginner'] ?? 'مبتدئ';

$genderLabels = [
    'male' => 'ذكر',
    'female' => 'أنثى'
];
$userGender = $genderLabels[$user['gender'] ?? 'male'] ?? 'ذكر';
$age = calculateAge($user['birth_date'] ?? null);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحليل الجسم بالذكاء الاصطناعي | FitArabia</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* جميع الأنماط كما هي - نفس الكود السابق */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #0f172a; color: #f1f5f9; min-height: 100vh; }
        .header { background: #1e293b; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 100; flex-wrap: wrap; gap: 8px; }
        .header .brand { display: flex; align-items: center; gap: 12px; }
        .header .brand .icon { width: 42px; height: 42px; background: linear-gradient(135deg, #2e7d32, #4caf50); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: white; box-shadow: 0 4px 15px rgba(46,125,50,0.3); }
        .header .brand h5 { font-weight: 800; font-size: 1.15rem; margin: 0; color: #f8fafc; }
        .header .brand small { color: #94a3b8; font-size: 0.7rem; display: block; margin-top: -2px; }
        .header .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .header .back-btn { color: #94a3b8; text-decoration: none; font-size: 0.85rem; padding: 6px 14px; border-radius: 12px; background: rgba(255,255,255,0.05); transition: 0.3s; border: 1px solid transparent; }
        .header .back-btn:hover { background: rgba(255,255,255,0.1); color: #f8fafc; border-color: rgba(255,255,255,0.1); }
        .ai-badge { background: linear-gradient(135deg, #1a237e, #283593); color: #90caf9; font-size: 0.65rem; padding: 2px 12px; border-radius: 20px; font-weight: 600; border: 1px solid rgba(144,202,249,0.15); }
        .container-custom { max-width: 800px; margin: 0 auto; padding: 20px 16px; }
        .profile-card { background: rgba(46,125,50,0.06); border-radius: 16px; padding: 16px 20px; border: 1px solid rgba(46,125,50,0.15); margin-bottom: 20px; }
        .profile-card .header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .profile-card .header-row .title { font-size: 0.9rem; font-weight: 700; color: #81c784; }
        .profile-card .header-row .edit-btn { font-size: 0.7rem; color: #4caf50; background: rgba(76,175,80,0.15); padding: 4px 12px; border-radius: 8px; text-decoration: none; transition: 0.2s; }
        .profile-card .header-row .edit-btn:hover { background: rgba(76,175,80,0.25); }
        .profile-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 8px; }
        .profile-grid .item { text-align: center; }
        .profile-grid .item .label { font-size: 0.6rem; color: #94a3b8; display: block; }
        .profile-grid .item .value { font-size: 0.95rem; font-weight: 700; color: #f1f5f9; }
        .profile-grid .item .value.missing { color: #ef4444; }
        .warning-message { margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(239,68,68,0.2); text-align: center; font-size: 0.75rem; color: #ef4444; }
        .card-custom { background: #1e293b; border-radius: 16px; padding: 20px; border: 1px solid rgba(255,255,255,0.05); margin-bottom: 16px; }
        .card-custom .card-title { font-size: 0.95rem; font-weight: 700; color: #f1f5f9; margin-bottom: 12px; }
        .analysis-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .analysis-btn { padding: 12px 8px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05); background: rgba(255,255,255,0.03); color: #94a3b8; text-align: center; cursor: pointer; transition: 0.3s; font-family: 'Tajawal', sans-serif; }
        .analysis-btn:hover { border-color: rgba(76,175,80,0.3); }
        .analysis-btn.active { border-color: #4caf50; background: rgba(46,125,50,0.15); color: #ffffff; }
        .analysis-btn .icon { font-size: 1.5rem; display: block; margin-bottom: 4px; }
        .analysis-btn .label { font-size: 0.65rem; }
        .upload-area { border: 2px dashed rgba(255,255,255,0.08); border-radius: 12px; padding: 30px 20px; text-align: center; transition: 0.3s; min-height: 200px; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .upload-area:hover { border-color: rgba(76,175,80,0.3); }
        .upload-area .placeholder-icon { font-size: 3rem; margin-bottom: 8px; }
        .upload-area .placeholder-text { color: #666; font-size: 0.9rem; }
        .upload-area img { width: 100%; max-height: 300px; border-radius: 8px; object-fit: contain; }
        .upload-area .change-btn { margin-top: 12px; background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.2); border-radius: 8px; padding: 6px 16px; color: #ef4444; font-size: 0.8rem; cursor: pointer; transition: 0.2s; font-family: 'Tajawal', sans-serif; }
        .upload-area .change-btn:hover { background: rgba(239,68,68,0.25); }
        .upload-buttons { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 12px; }
        .upload-buttons .btn-upload { padding: 10px 20px; border-radius: 12px; border: none; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: 0.3s; font-family: 'Tajawal', sans-serif; display: flex; align-items: center; gap: 8px; }
        .btn-upload.gallery { background: #4caf50; color: white; }
        .btn-upload.gallery:hover { background: #388e3c; }
        .btn-upload.camera { background: #2e7d32; color: white; border: 1px solid rgba(76,175,80,0.3); }
        .btn-upload.camera:hover { background: #1b5e20; }
        #fileInput { display: none; }
        .requirements-list { list-style: none; padding: 0; margin: 0; }
        .requirements-list li { display: flex; align-items: center; gap: 8px; padding: 4px 0; font-size: 0.8rem; color: #a5d6a7; }
        .requirements-list li .dot { color: #81c784; }
        .tips-box { background: rgba(255,193,7,0.06); border: 1px solid rgba(255,193,7,0.15); border-radius: 12px; padding: 16px; margin-bottom: 16px; }
        .tips-box .title { font-weight: 700; color: #ffd54f; font-size: 0.9rem; margin-bottom: 6px; }
        .tips-box .content { font-size: 0.8rem; color: #ffe082; line-height: 1.8; }
        .btn-analyze { width: 100%; padding: 16px; border-radius: 14px; border: none; font-weight: 700; font-size: 1rem; cursor: pointer; transition: 0.3s; font-family: 'Tajawal', sans-serif; }
        .btn-analyze.ready { background: linear-gradient(135deg, #2e7d32, #4caf50); color: white; box-shadow: 0 4px 15px rgba(46,125,50,0.3); }
        .btn-analyze.ready:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(46,125,50,0.4); }
        .btn-analyze.ready:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .btn-analyze.disabled { background: rgba(255,255,255,0.05); color: #666; cursor: not-allowed; }
        .status-ready { margin-top: 12px; padding: 10px; background: rgba(46,125,50,0.08); border-radius: 8px; border: 1px solid rgba(46,125,50,0.15); text-align: center; font-size: 0.85rem; color: #81c784; }
        .alert-custom { border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; border: none; }
        .alert-custom-danger { background: rgba(239,68,68,0.15); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
        .alert-custom-success { background: rgba(46,125,50,0.15); color: #81c784; border: 1px solid rgba(46,125,50,0.2); }
        .result-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index: 1000; justify-content: center; align-items: center; padding: 20px; }
        .result-overlay.open { display: flex; }
        .result-box { background: #1e293b; border-radius: 24px; padding: 28px 24px; max-width: 650px; width: 100%; max-height: 85vh; overflow-y: auto; border: 1px solid rgba(255,255,255,0.05); }
        .result-box .result-title { font-size: 1.2rem; font-weight: 800; color: #f1f5f9; text-align: center; margin-bottom: 16px; }
        .result-box .result-content { font-size: 0.95rem; line-height: 1.9; color: #e2e8f0; white-space: pre-wrap; word-wrap: break-word; }
        .result-box .result-content strong { color: #81c784; }
        .result-box .close-btn { width: 100%; padding: 12px; border-radius: 12px; border: none; background: #2e7d32; color: white; font-weight: 700; font-size: 1rem; cursor: pointer; transition: 0.3s; margin-top: 16px; font-family: 'Tajawal', sans-serif; }
        .result-box .close-btn:hover { background: #1b5e20; }
        .spinner { display: inline-block; width: 20px; height: 20px; border: 3px solid rgba(255,255,255,0.3); border-top-color: #ffffff; border-radius: 50%; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 576px) {
            .header { padding: 10px 14px; }
            .header .brand h5 { font-size: 1rem; }
            .container-custom { padding: 12px; }
            .profile-grid { grid-template-columns: repeat(2, 1fr); }
            .analysis-grid { grid-template-columns: repeat(2, 1fr); }
            .result-box { padding: 20px 16px; }
            .upload-area { min-height: 150px; padding: 20px; }
            .upload-area .placeholder-icon { font-size: 2.5rem; }
        }

        @media (max-width: 400px) {
            .profile-grid { grid-template-columns: repeat(2, 1fr); gap: 4px; }
            .profile-grid .item .value { font-size: 0.8rem; }
            .analysis-btn .icon { font-size: 1.2rem; }
            .analysis-btn .label { font-size: 0.55rem; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #2d8f47; border-radius: 10px; }
    </style>
</head>

<body>

    <!-- Header -->
    <header class="header">
        <div class="brand">
            <div class="icon">📸</div>
            <div>
                <h5>تحليل الجسم</h5>
                <small>تحليل ذكي بالذكاء الاصطناعي</small>
            </div>
        </div>
        <div class="actions">
            <span class="ai-badge">⚡ Gemini 2.0 Flash</span>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> <span class="d-none d-sm-inline">رجوع</span>
            </a>
        </div>
    </header>

    <div class="container-custom">

        <!-- عرض رسائل الخطأ -->
        <?php if ($error): ?>
            <div class="alert-custom alert-custom-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Profile Data -->
        <div class="profile-card">
            <div class="header-row">
                <span class="title"><?= $hasBasicData ? '✅' : '⚠️' ?> بيانات الملف الشخصي</span>
                <a href="profile.php" class="edit-btn">✏️ تعديل</a>
            </div>
            <div class="profile-grid">
                <div class="item">
                    <span class="label">العمر</span>
                    <span class="value"><?= $age ?: '--' ?></span>
                </div>
                <div class="item">
                    <span class="label">الطول</span>
                    <span class="value <?= $user['height'] ? '' : 'missing' ?>"><?= $user['height'] ? $user['height'] . ' سم' : '--' ?></span>
                </div>
                <div class="item">
                    <span class="label">الوزن</span>
                    <span class="value <?= $user['current_weight'] ? '' : 'missing' ?>"><?= $user['current_weight'] ? $user['current_weight'] . ' كجم' : '--' ?></span>
                </div>
                <div class="item">
                    <span class="label">الجنس</span>
                    <span class="value"><?= $userGender ?></span>
                </div>
                <?php if ($user['target_weight']): ?>
                <div class="item">
                    <span class="label">الوزن المستهدف</span>
                    <span class="value" style="color:#f59e0b;"><?= $user['target_weight'] ?> كجم</span>
                </div>
                <?php endif; ?>
                <div class="item">
                    <span class="label">مستوى اللياقة</span>
                    <span class="value"><?= $userLevel ?></span>
                </div>
            </div>
            <?php if (!$hasBasicData): ?>
            <div class="warning-message">
                ⚠️ الرجاء إكمال بيانات الطول والوزن في الملف الشخصي
            </div>
            <?php endif; ?>
        </div>

        <!-- Analysis Type -->
        <div class="card-custom">
            <div class="card-title">📊 نوع التحليل</div>
            <div class="analysis-grid" id="analysisTypeGrid">
                <div class="analysis-btn active" data-type="full">
                    <span class="icon">🔬</span>
                    <span class="label">تحليل كامل</span>
                </div>
                <div class="analysis-btn" data-type="bodyFat">
                    <span class="icon">📊</span>
                    <span class="label">نسبة الدهون</span>
                </div>
                <div class="analysis-btn" data-type="muscleMass">
                    <span class="icon">💪</span>
                    <span class="label">كتلة العضلات</span>
                </div>
                <div class="analysis-btn" data-type="posture">
                    <span class="icon">🧘</span>
                    <span class="label">وضعية الجسم</span>
                </div>
            </div>
        </div>

        <!-- Image Upload -->
        <div class="card-custom">
            <div class="card-title">📷 رفع الصورة</div>
            <div class="upload-area" id="uploadArea">
                <div id="uploadPlaceholder">
                    <span class="placeholder-icon">📷</span>
                    <span class="placeholder-text">لا توجد صورة</span>
                    <div class="upload-buttons">
                        <button type="button" class="btn-upload gallery" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-image"></i> اختر صورة
                        </button>
                        <button type="button" class="btn-upload camera" id="cameraBtn">
                            <i class="fas fa-camera"></i> التقط صورة
                        </button>
                    </div>
                </div>
                <div id="uploadPreview" style="display:none; width:100%;">
                    <img id="imagePreview" src="" alt="الصورة المختارة">
                    <button type="button" class="change-btn" onclick="removeImage()">
                        <i class="fas fa-times"></i> تغيير الصورة
                    </button>
                </div>
            </div>
            <input type="file" id="fileInput" accept="image/*">
            <input type="hidden" id="imageData" value="">
        </div>

        <!-- Requirements -->
        <div class="card-custom">
            <div class="card-title">📋 متطلبات الصورة</div>
            <ul class="requirements-list">
                <li><span class="dot">•</span> صورة واضحة للجسم كامل</li>
                <li><span class="dot">•</span> إضاءة جيدة</li>
                <li><span class="dot">•</span> ملابس مناسبة</li>
                <li><span class="dot">•</span> وضعية مستقيمة</li>
            </ul>
        </div>

        <!-- Tips -->
        <div class="tips-box">
            <div class="title">💡 نصائح للحصول على أفضل نتيجة</div>
            <div class="content">
                • قف بشكل مستقيم أمام خلفية بسيطة<br>
                • تأكد من إضاءة جيدة على الجسم بالكامل<br>
                • ارتدِ ملابس رياضية تظهر شكل الجسم<br>
                • ابتعد عن الكاميرا بمسافة مناسبة
            </div>
        </div>

        <!-- Analyze Button -->
        <div style="margin-top: 16px;">
            <form method="POST" action="" id="analyzeForm">
                <input type="hidden" name="analysis_type" id="analysisTypeInput" value="full">
                <input type="hidden" name="image_data" id="imageDataInput" value="">
                <button type="submit" name="analyze" class="btn-analyze <?= $hasBasicData ? 'ready' : 'disabled' ?>" 
                        id="analyzeBtn" <?= !$hasBasicData ? 'disabled' : '' ?>>
                    <?php if ($hasBasicData): ?>
                        <i class="fas fa-robot"></i> تحليل بالذكاء الاصطناعي
                    <?php else: ?>
                        ⚠️ أكمل بيانات الطول والوزن
                    <?php endif; ?>
                </button>
            </form>

            <?php if ($hasBasicData): ?>
            <div class="status-ready" id="statusReady">
                ✅ جاهز للتحليل
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Result Modal -->
    <div class="result-overlay <?= $showResult ? 'open' : '' ?>" id="resultModal">
        <div class="result-box">
            <div class="result-title">📊 نتيجة التحليل</div>
            <div class="result-content" id="resultContent">
                <?= nl2br(htmlspecialchars($analysisResult)) ?>
            </div>
            <button class="close-btn" onclick="closeResult()">إغلاق</button>
        </div>
    </div>

    <script>
        // ============================================================
        // Analysis Type Selection
        // ============================================================
        const typeButtons = document.querySelectorAll('.analysis-btn');
        const analysisTypeInput = document.getElementById('analysisTypeInput');

        typeButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                typeButtons.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                analysisTypeInput.value = this.dataset.type;
            });
        });

        // ============================================================
        // Image Upload - File Input
        // ============================================================
        const fileInput = document.getElementById('fileInput');
        const uploadPlaceholder = document.getElementById('uploadPlaceholder');
        const uploadPreview = document.getElementById('uploadPreview');
        const imagePreview = document.getElementById('imagePreview');
        const imageDataInput = document.getElementById('imageDataInput');

        fileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    // ✅ الحصول على البيانات base64 بدون البادئة
                    const base64Data = event.target.result.split(',')[1];
                    imagePreview.src = event.target.result;
                    imageDataInput.value = base64Data;
                    uploadPlaceholder.style.display = 'none';
                    uploadPreview.style.display = 'block';
                    updateAnalyzeButton();
                    
                    console.log('✅ Image loaded, size:', base64Data.length);
                };
                reader.readAsDataURL(file);
            }
        });

        // ============================================================
        // Camera Capture
        // ============================================================
        document.getElementById('cameraBtn').addEventListener('click', function() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.capture = 'environment';
            input.onchange = function(e) {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        const base64Data = event.target.result.split(',')[1];
                        imagePreview.src = event.target.result;
                        imageDataInput.value = base64Data;
                        uploadPlaceholder.style.display = 'none';
                        uploadPreview.style.display = 'block';
                        updateAnalyzeButton();
                        console.log('✅ Camera image loaded, size:', base64Data.length);
                    };
                    reader.readAsDataURL(file);
                }
            };
            input.click();
        });

        // ============================================================
        // Remove Image
        // ============================================================
        function removeImage() {
            uploadPlaceholder.style.display = 'block';
            uploadPreview.style.display = 'none';
            imagePreview.src = '';
            imageDataInput.value = '';
            fileInput.value = '';
            updateAnalyzeButton();
        }

        // ============================================================
        // Update Analyze Button
        // ============================================================
        function updateAnalyzeButton() {
            const hasImage = imageDataInput.value.length > 0;
            const hasData = <?= $hasBasicData ? 'true' : 'false' ?>;
            const btn = document.getElementById('analyzeBtn');
            const status = document.getElementById('statusReady');
            
            if (hasImage && hasData) {
                btn.className = 'btn-analyze ready';
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-robot"></i> تحليل بالذكاء الاصطناعي';
                if (status) status.style.display = 'block';
            } else if (!hasData) {
                btn.className = 'btn-analyze disabled';
                btn.disabled = true;
                btn.innerHTML = '⚠️ أكمل بيانات الطول والوزن';
                if (status) status.style.display = 'none';
            } else {
                btn.className = 'btn-analyze disabled';
                btn.disabled = true;
                btn.innerHTML = '📷 اختر صورة أولاً';
                if (status) status.style.display = 'none';
            }
        }

        // ============================================================
        // Result Modal
        // ============================================================
        function closeResult() {
            document.getElementById('resultModal').classList.remove('open');
            document.getElementById('analyzeBtn').disabled = false;
        }

        // ============================================================
        // Form Submit - Show Loading
        // ============================================================
        document.getElementById('analyzeForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('analyzeBtn');
            const imageData = document.getElementById('imageDataInput').value;
            
            if (!imageData || imageData.length < 100) {
                e.preventDefault();
                alert('الرجاء اختيار صورة أولاً');
                return;
            }
            
            if (!<?= $hasBasicData ? 'true' : 'false' ?>) {
                e.preventDefault();
                alert('الرجاء إكمال بيانات الطول والوزن في الملف الشخصي');
                return;
            }
            
            btn.innerHTML = '<span class="spinner"></span> جاري التحليل مع Gemini...';
            btn.disabled = true;
            
            console.log('📤 Sending analysis request...');
            console.log('📊 Analysis type:', document.getElementById('analysisTypeInput').value);
            console.log('📏 Image data length:', imageData.length);
        });

        // ============================================================
        // Close modal on outside click
        // ============================================================
        document.getElementById('resultModal').addEventListener('click', function(e) {
            if (e.target === this) closeResult();
        });

        // ============================================================
        // Close modal on Escape key
        // ============================================================
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('resultModal');
                if (modal.classList.contains('open')) {
                    closeResult();
                }
            }
        });

        // ============================================================
        // Init
        // ============================================================
        updateAnalyzeButton();

        console.log('📸 تحليل الجسم - FitArabia');
        console.log('✅ جاهز لتحليل الصور مع Gemini 2.0 Flash');
        
        <?php if ($showResult): ?>
        console.log('✅ Result shown, length:', <?= strlen($analysisResult) ?>);
        <?php endif; ?>
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>