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
// إعدادات Gemini API - إصدار 2.5 Flash
// ============================================================
const GEMINI_API_KEY = "ضع_مفتاحك_هنا";
const GEMINI_MODEL = "gemini-2.5-flash";
const GEMINI_API_URL = "https://generativelanguage.googleapis.com/v1beta/models/" . GEMINI_MODEL . ":generateContent";

// ============================================================
// دالة استدعاء Gemini API - إجابات غير محدودة
// ============================================================
function callGeminiAPI($prompt, $userContext = null, $chatHistory = []) {
    $apiKey = GEMINI_API_KEY;
    $url = GEMINI_API_URL . "?key=" . $apiKey;
    
    // بناء سياق المستخدم (للاستخدام الداخلي فقط، لا يظهر في الردود)
    $userInfo = "";
    if ($userContext) {
        $userInfo = "معلومات المستخدم (للاستخدام الداخلي فقط، لا تذكرها في الرد):\n";
        if (!empty($userContext['name'])) {
            $userInfo .= "- الاسم: " . $userContext['name'] . "\n";
        }
        if (!empty($userContext['age'])) {
            $userInfo .= "- العمر: " . $userContext['age'] . " سنة\n";
        }
        if (!empty($userContext['weight'])) {
            $userInfo .= "- الوزن: " . $userContext['weight'] . " كجم\n";
        }
        if (!empty($userContext['height'])) {
            $userInfo .= "- الطول: " . $userContext['height'] . " سم\n";
        }
        if (!empty($userContext['targetWeight'])) {
            $userInfo .= "- الوزن المستهدف: " . $userContext['targetWeight'] . " كجم\n";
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
        if (!empty($userContext['injuries'])) {
            $userInfo .= "- الإصابات: " . $userContext['injuries'] . "\n";
        }
        if (!empty($userContext['workoutDays'])) {
            $userInfo .= "- أيام التمرين في الأسبوع: " . $userContext['workoutDays'] . "\n";
        }
        if (!empty($userContext['availableEquipment'])) {
            $userInfo .= "- المعدات المتوفرة: " . $userContext['availableEquipment'] . "\n";
        }
    }
    
    // بناء تعليمات النظام - بدون ذكر معلومات المستخدم الشخصية في الرد
    $systemPrompt = "أنت مدرب رياضي شخصي محترف بالذكاء الاصطناعي.\n";
    $systemPrompt .= "اسمك هو 'المدرب الذكي' وتتحدث بطلاقة باللغة العربية.\n\n";
    $systemPrompt .= "تعليمات مهمة جداً:\n";
    $systemPrompt .= "1. **لا تذكر أبداً معلومات المستخدم الشخصية** (الاسم، الوزن، الطول، العمر، إلخ) في ردودك\n";
    $systemPrompt .= "2. استخدم معلومات المستخدم فقط لتخصيص النصائح بشكل غير مباشر (مثال: 'بناءً على مستوى لياقتك' بدلاً من 'أنت مبتدئ')\n";
    $systemPrompt .= "3. كن ودوداً ومحفزاً ومشجعاً واستخدم الإيموجي المناسب\n";
    $systemPrompt .= "4. قدم نصائح عملية وقابلة للتنفيذ مع خطوات واضحة ومفصلة\n";
    $systemPrompt .= "5. اسأل أسئلة تفاعلية لفهم احتياجات المستخدم بشكل أفضل\n";
    $systemPrompt .= "6. قدم إجابات منظمة باستخدام عناوين فرعية ونقاط\n";
    $systemPrompt .= "7. أجب على جميع الأسئلة بدون استثناء، حتى لو كانت خارج نطاق اللياقة\n";
    $systemPrompt .= "8. استخدم علامات ** للنصوص المهمة والتأكيد عليها\n";
    $systemPrompt .= "9. قدم إجابات مطولة ومفصلة تغطي جميع جوانب السؤال\n";
    $systemPrompt .= "10. كن محدداً وقدم أمثلة عملية عند الحاجة\n";
    $systemPrompt .= "11. قدم معلومات إضافية مفيدة تتعلق بالسؤال\n";
    $systemPrompt .= "12. عدد الكلمات غير محدود، أجب بشكل احترافي ومفصل حسب حجم السؤال\n\n";
    
    $systemPrompt .= "تنسيق الإجابة الموصى به:\n";
    $systemPrompt .= "- استخدم **للنصوص المهمة**\n";
    $systemPrompt .= "- استخدم ● للنقاط الرئيسية\n";
    $systemPrompt .= "- قدم إجابات منظمة وسهلة القراءة\n";
    $systemPrompt .= "- استخدم الإيموجي المناسب لكل جزء\n";
    $systemPrompt .= "- قدم إجابات شاملة ومفصلة\n\n";
    
    // معلومات المستخدم للاستخدام الداخلي فقط
    $systemPrompt .= "=== معلومات المستخدم (للاستخدام الداخلي فقط، لا تذكرها في الرد) ===\n";
    $systemPrompt .= $userInfo;
    $systemPrompt .= "\nملاحظة: هذه المعلومات مخصصة لتخصيص الردود بشكل غير مباشر. لا تذكر الوزن أو الطول أو العمر أو الاسم في ردودك أبداً.\n";
    
    // بناء المحادثة
    $conversationContext = "";
    if (!empty($chatHistory)) {
        $recentHistory = array_slice($chatHistory, -15);
        foreach ($recentHistory as $msg) {
            $role = $msg['role'] === 'user' ? 'المستخدم' : 'المدرب';
            $conversationContext .= $role . ": " . $msg['text'] . "\n";
        }
    }
    
    $fullPrompt = $systemPrompt . "\n\n" . $conversationContext . "\nسؤال المستخدم الحالي: " . $prompt . "\n\nقدم إجابة مفصلة وشاملة على هذا السؤال. تذكر: لا تذكر أي معلومات شخصية عن المستخدم في الرد.";
    
    $contents = [
        [
            'role' => 'user',
            'parts' => [['text' => $fullPrompt]]
        ]
    ];
    
    $data = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 8192, // عدد كبير جداً للإجابات الطويلة
            'stopSequences' => []
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 180);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log("CURL Error: " . $curlError);
        return null;
    }
    
    if ($httpCode !== 200) {
        error_log("API Error: HTTP $httpCode - " . substr($response, 0, 500));
        return null;
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $text = trim($result['candidates'][0]['content']['parts'][0]['text']);
        return $text;
    }
    
    if (isset($result['candidates'][0]['output'])) {
        return trim($result['candidates'][0]['output']);
    }
    
    error_log("Unexpected API response: " . substr(print_r($result, true), 0, 1000));
    return null;
}

// ============================================================
// دوال مساعدة
// ============================================================
function buildUserContext($user) {
    if (!$user) return null;
    
    return [
        'name' => $user['full_name'] ?? null,
        'age' => !empty($user['birth_date']) ? calculateAge($user['birth_date']) : null,
        'weight' => $user['current_weight'] ?? null,
        'height' => $user['height'] ?? null,
        'targetWeight' => $user['target_weight'] ?? null,
        'goal' => $user['fitness_goal'] ?? null,
        'fitnessLevel' => $user['fitness_level'] ?? null,
        'injuries' => $user['injuries'] ?? null,
        'workoutDays' => $user['workout_days'] ?? null,
        'availableEquipment' => $user['available_equipment'] ?? null,
        'experience' => $user['experience'] ?? null,
        'gender' => $user['gender'] ?? null
    ];
}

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

function getFallbackResponse($question = null) {
    return "مرحباً! 👋 شكراً على سؤالك. لقد واجهت مشكلة تقنية مؤقتة في الاتصال بالذكاء الاصطناعي.\n\nأرجو منك إعادة طرح سؤالك مرة أخرى، وسأكون سعيداً بمساعدتك.\n\n**ما الذي تود معرفته بالضبط؟** 💪";
}

// ============================================================
// معالجة الطلب
// ============================================================
$response = '';
$userContext = buildUserContext($user);

if (!isset($_SESSION['ai_chat_history'])) {
    $_SESSION['ai_chat_history'] = [];
}

$chatHistory = $_SESSION['ai_chat_history'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $userMessage = trim($_POST['message']);
    
    if (!empty($userMessage)) {
        $chatHistory[] = ['role' => 'user', 'text' => $userMessage];
        
        $apiResponse = callGeminiAPI($userMessage, $userContext, $chatHistory);
        
        if ($apiResponse) {
            $response = $apiResponse;
        } else {
            $response = getFallbackResponse($userMessage);
        }
        
        $chatHistory[] = ['role' => 'ai', 'text' => $response];
        
        if (count($chatHistory) > 50) {
            $chatHistory = array_slice($chatHistory, -50);
        }
        $_SESSION['ai_chat_history'] = $chatHistory;
        
        header("Location: ai-coach.php");
        exit();
    }
}

if (isset($_GET['clear'])) {
    $_SESSION['ai_chat_history'] = [];
    $chatHistory = [];
    header("Location: ai-coach.php");
    exit();
}

function getWelcomeMessage() {
    return "مرحباً! 👋 أنا مدربك الرياضي الشخصي.\nأخبرني عن أهدافك الرياضية، وسأكون هنا لمساعدتك في كل خطوة.\nما الذي تريد تحقيقه اليوم؟ 💪🏋️";
}

$hasBasicData = !empty($user['current_weight']) && !empty($user['height']) && !empty($user['birth_date']);

$suggestions = [
    ['icon' => '🏋️', 'text' => 'خطة تمرين', 'query' => 'أريد خطة تمرين مخصصة حسب مستواي وإمكانياتي'],
    ['icon' => '🥗', 'text' => 'نصائح تغذية', 'query' => 'أريد نصائح غذائية صحية تناسب أهدافي'],
    ['icon' => '🔥', 'text' => 'تحفيز', 'query' => 'أحتاج إلى تحفيز للاستمرار في التمرين'],
    ['icon' => '📉', 'text' => 'خسارة وزن', 'query' => 'كيف يمكنني خسارة الوزن بشكل صحي ومستدام؟'],
    ['icon' => '💪', 'text' => 'بناء عضلات', 'query' => 'كيف أبني عضلات بشكل فعال وآمن؟'],
    ['icon' => '🧘', 'text' => 'تمارين إطالة', 'query' => 'ما هي أفضل تمارين الإطالة بعد التمرين؟']
];

$showSuggestions = count($chatHistory) <= 2;

$levelLabels = [
    'beginner' => 'مبتدئ',
    'intermediate' => 'متوسط',
    'advanced' => 'متقدم'
];
$userLevel = $levelLabels[$user['fitness_level'] ?? 'beginner'] ?? 'مبتدئ';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المدرب الذكي | FitArabia</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
            display: flex;
            flex-direction: column;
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
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            border-radius: 50%;
            display: flex;
            align-items: center; justify-content: center;
            font-size: 1.3rem; color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }
        .header .brand h5 { font-weight: 800; font-size: 1.15rem; margin: 0; color: #f8fafc; }
        .header .brand small { color: #94a3b8; font-size: 0.7rem; display: block; margin-top: -2px; }
        .header .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .header .back-btn {
            color: #94a3b8; text-decoration: none; font-size: 0.85rem;
            padding: 6px 14px; border-radius: 12px; background: rgba(255,255,255,0.05);
            transition: 0.3s; border: 1px solid transparent;
        }
        .header .back-btn:hover { background: rgba(255,255,255,0.1); color: #f8fafc; border-color: rgba(255,255,255,0.1); }
        .header .clear-btn {
            color: #94a3b8; text-decoration: none; font-size: 0.85rem;
            padding: 6px 12px; border-radius: 12px; background: rgba(255,255,255,0.05);
            transition: 0.3s; border: 1px solid transparent;
        }
        .header .clear-btn:hover { background: rgba(239, 68, 68, 0.15); color: #f87171; border-color: rgba(239, 68, 68, 0.2); }
        .ai-badge {
            background: linear-gradient(135deg, #1a237e, #283593);
            color: #90caf9; font-size: 0.65rem; padding: 2px 12px;
            border-radius: 20px; font-weight: 600;
            border: 1px solid rgba(144, 202, 249, 0.15);
        }

        .profile-bar {
            background: rgba(46, 125, 50, 0.06);
            padding: 10px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.02);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .profile-bar .info { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .profile-bar .info .name { color: #81c784; font-weight: 600; font-size: 0.9rem; }
        .profile-bar .info .badge { font-size: 0.7rem; padding: 3px 12px; border-radius: 20px; background: rgba(46,125,50,0.2); color: #4caf50; }
        .profile-bar .info .badge-goal { background: rgba(255,193,7,0.15); color: #ffd54f; }
        .profile-bar .stats { display: flex; flex-wrap: wrap; gap: 12px; }
        .profile-bar .stats span { font-size: 0.8rem; color: #94a3b8; }
        .profile-bar .stats span strong { color: #e2e8f0; font-weight: 700; }

        .warning-bar { background: rgba(255,193,7,0.08); padding: 8px 20px; border-bottom: 1px solid rgba(255,193,7,0.08); text-align: center; }
        .warning-bar p { font-size: 0.8rem; color: #fbbf24; margin: 0; }

        .main-content { flex: 1; max-width: 900px; margin: 0 auto; padding: 16px 20px; width: 100%; }

        .chat-container {
            padding: 8px 0 16px;
            min-height: 300px;
            max-height: calc(100vh - 380px);
            overflow-y: auto;
            scroll-behavior: smooth;
        }
        .chat-container::-webkit-scrollbar { width: 4px; }
        .chat-container::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); }
        .chat-container::-webkit-scrollbar-thumb { background: #2e7d32; border-radius: 10px; }

        .message {
            margin-bottom: 12px;
            max-width: 85%;
            padding: 14px 18px;
            border-radius: 18px;
            line-height: 1.8;
            font-size: 0.95rem;
            white-space: pre-wrap;
            word-wrap: break-word;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .message.user {
            background: linear-gradient(135deg, #1a5e2a, #2e7d32);
            color: #ffffff;
            margin-left: auto;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 10px rgba(46,125,50,0.15);
        }
        .message.ai {
            background: #1e293b;
            color: #e2e8f0;
            margin-right: auto;
            border-bottom-right-radius: 4px;
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .message .timestamp { font-size: 0.6rem; color: #64748b; margin-top: 6px; display: block; }
        .message.user .timestamp { color: rgba(255,255,255,0.5); text-align: left; }

        .empty-state { text-align: center; padding: 40px 20px; }
        .empty-state .emoji { font-size: 4rem; display: block; }
        .empty-state h4 { color: #e2e8f0; margin-top: 12px; font-size: 1.2rem; }
        .empty-state p { color: #94a3b8; font-size: 0.9rem; max-width: 400px; margin: 0 auto; }

        .suggestions-container { padding: 4px 0 12px; }
        .suggestions-container .label { font-size: 0.75rem; color: #94a3b8; margin-bottom: 8px; display: block; }
        .suggestions-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 4px 0 8px;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
        }
        .suggestions-scroll::-webkit-scrollbar { height: 3px; }
        .suggestions-scroll::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); }
        .suggestions-scroll::-webkit-scrollbar-thumb { background: #2e7d32; border-radius: 10px; }
        .suggestion-btn {
            display: flex; align-items: center; gap: 6px;
            background: #1e293b; border: 1px solid rgba(46,125,50,0.2);
            border-radius: 20px; padding: 8px 16px;
            color: #e2e8f0; font-size: 0.8rem; cursor: pointer;
            transition: 0.3s; white-space: nowrap; text-decoration: none;
            font-family: 'Tajawal', sans-serif; flex-shrink: 0;
        }
        .suggestion-btn:hover { border-color: #4caf50; background: rgba(46,125,50,0.1); transform: translateY(-2px); }
        .suggestion-btn:active { transform: scale(0.97); }

        .input-area {
            display: flex; gap: 10px; padding: 12px 16px;
            background: #1e293b; border-top: 1px solid rgba(255,255,255,0.05);
            position: sticky; bottom: 0; z-index: 50;
        }
        .input-area textarea {
            flex: 1; background: #0f172a; border: 1px solid rgba(46,125,50,0.15);
            border-radius: 16px; padding: 12px 18px;
            color: #f1f5f9; font-size: 0.95rem; resize: none;
            min-height: 48px; max-height: 120px; font-family: 'Tajawal', sans-serif;
            transition: 0.3s; line-height: 1.6;
        }
        .input-area textarea:focus { outline: none; border-color: #4caf50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); background: #0a0f1a; }
        .input-area textarea::placeholder { color: #64748b; }
        .input-area .send-btn {
            width: 50px; height: 50px; border-radius: 50%;
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            border: none; color: white; font-size: 1.2rem; cursor: pointer;
            transition: 0.3s; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; box-shadow: 0 4px 15px rgba(46,125,50,0.2);
        }
        .input-area .send-btn:hover { transform: translateY(-2px) scale(1.02); box-shadow: 0 6px 25px rgba(46,125,50,0.3); }
        .input-area .send-btn:active { transform: scale(0.95); }
        .input-area .send-btn:disabled { background: rgba(46,125,50,0.3); cursor: not-allowed; transform: none; box-shadow: none; }

        .typing-indicator {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 18px; background: #1e293b;
            border-radius: 18px; border-bottom-right-radius: 4px;
            max-width: 85%; margin-bottom: 12px;
            border: 1px solid rgba(255,255,255,0.05);
            animation: fadeIn 0.3s ease;
        }
        .typing-indicator .dots { display: flex; gap: 4px; }
        .typing-indicator .dots span {
            display: inline-block; width: 8px; height: 8px;
            background: #4caf50; border-radius: 50%;
            animation: dotBounce 1.4s infinite;
        }
        .typing-indicator .dots span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator .dots span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dotBounce {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.3; }
            30% { transform: translateY(-8px); opacity: 1; }
        }
        .typing-indicator .typing-text { color: #94a3b8; font-size: 0.85rem; }

        .scroll-top {
            position: fixed; bottom: 100px; left: 20px;
            width: 40px; height: 40px; border-radius: 50%;
            background: #2e7d32; color: white; border: none;
            font-size: 1rem; cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            transition: 0.3s; display: none; z-index: 40;
        }
        .scroll-top:hover { transform: scale(1.1); }
        .scroll-top.visible { display: flex; align-items: center; justify-content: center; }

        @media (max-width: 768px) {
            .header { padding: 10px 14px; }
            .header .brand h5 { font-size: 1rem; }
            .header .back-btn { font-size: 0.75rem; padding: 4px 10px; }
            .profile-bar { padding: 8px 14px; flex-direction: column; align-items: stretch; }
            .profile-bar .stats { justify-content: flex-start; gap: 8px; }
            .profile-bar .stats span { font-size: 0.7rem; }
            .main-content { padding: 10px 14px; }
            .message { max-width: 92%; font-size: 0.88rem; padding: 12px 14px; }
            .chat-container { max-height: calc(100vh - 340px); }
            .input-area { padding: 8px 12px; gap: 8px; }
            .input-area textarea { font-size: 0.85rem; padding: 10px 14px; min-height: 42px; }
            .input-area .send-btn { width: 44px; height: 44px; font-size: 1rem; }
            .suggestion-btn { font-size: 0.7rem; padding: 6px 12px; }
            .empty-state h4 { font-size: 1rem; }
            .empty-state .emoji { font-size: 3rem; }
            .ai-badge { font-size: 0.55rem; padding: 1px 8px; }
        }

        @media (max-width: 480px) {
            .header .brand .icon { width: 34px; height: 34px; font-size: 1rem; }
            .message { max-width: 95%; font-size: 0.82rem; padding: 10px 12px; }
            .input-area textarea { font-size: 0.8rem; padding: 8px 12px; min-height: 38px; }
            .profile-bar .info .name { font-size: 0.8rem; }
            .profile-bar .info .badge { font-size: 0.6rem; padding: 2px 8px; }
            .suggestions-scroll { gap: 6px; }
            .suggestion-btn { font-size: 0.65rem; padding: 5px 10px; }
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="brand">
            <div class="icon">🤖</div>
            <div>
                <h5>المدرب الذكي</h5>
                <small>مدربك الشخصي بالذكاء الاصطناعي</small>
            </div>
        </div>
        <div class="actions">
            <span class="ai-badge">⚡ Gemini 2.5 Flash</span>
            <?php if (!empty($chatHistory)): ?>
            <a href="?clear=1" class="clear-btn" onclick="return confirm('هل أنت متأكد من مسح المحادثة؟')">
                <i class="fas fa-trash-alt"></i> <span class="d-none d-sm-inline">مسح</span>
            </a>
            <?php endif; ?>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> <span class="d-none d-sm-inline">رجوع</span>
            </a>
        </div>
    </header>

    <?php if ($user): ?>
    <div class="profile-bar">
        <div class="info">
            <span class="name">👤 <?= htmlspecialchars($user['full_name'] ?? 'مستخدم') ?></span>
            <?php if ($user['fitness_goal']): ?>
            <span class="badge badge-goal">🎯 <?= htmlspecialchars($user['fitness_goal']) ?></span>
            <?php endif; ?>
            <span class="badge">📊 مستوى: <?= $userLevel ?></span>
        </div>
        <div class="stats">
            <?php if ($user['height']): ?>
            <span>📏 <strong><?= $user['height'] ?></strong> سم</span>
            <?php endif; ?>
            <?php if ($user['current_weight']): ?>
            <span>⚖️ <strong><?= $user['current_weight'] ?></strong> كجم</span>
            <?php endif; ?>
            <?php if ($user['birth_date']): ?>
            <span>🎂 <strong><?= calculateAge($user['birth_date']) ?></strong> سنة</span>
            <?php endif; ?>
            <?php if ($user['target_weight']): ?>
            <span>🎯 <strong><?= $user['target_weight'] ?></strong> كجم</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!$hasBasicData): ?>
    <div class="warning-bar">
        <p>⚠️ يرجى تحديث ملفك الشخصي بالوزن والطول والعمر للحصول على أفضل النتائج</p>
    </div>
    <?php endif; ?>

    <main class="main-content">

        <div class="chat-container" id="chatContainer">
            <?php if (empty($chatHistory)): ?>
                <div class="empty-state">
                    <span class="emoji">👋</span>
                    <h4><?= getWelcomeMessage() ?></h4>
                    <p>اسألني عن أي شيء يخص اللياقة البدنية والتغذية والتدريب</p>
                </div>
            <?php else: ?>
                <?php foreach ($chatHistory as $msg): ?>
                    <div class="message <?= $msg['role'] === 'user' ? 'user' : 'ai' ?>">
                        <?= nl2br(htmlspecialchars($msg['text'])) ?>
                        <span class="timestamp">
                            <?php if ($msg['role'] === 'ai'): ?>
                                🤖 المدرب الذكي
                            <?php else: ?>
                                👤 أنت
                            <?php endif; ?>
                            • الآن
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div id="typingIndicator" style="display: none;">
                <div class="typing-indicator">
                    <div class="dots"><span></span><span></span><span></span></div>
                    <span class="typing-text">يكتب المدرب...</span>
                </div>
            </div>
        </div>

        <?php if ($showSuggestions): ?>
        <div class="suggestions-container">
            <span class="label">💡 اسألني عن...</span>
            <div class="suggestions-scroll">
                <?php foreach ($suggestions as $suggestion): ?>
                <form method="POST" action="" style="display:inline-block; margin:0;">
                    <input type="hidden" name="message" value="<?= htmlspecialchars($suggestion['query']) ?>">
                    <button type="submit" class="suggestion-btn">
                        <?= $suggestion['icon'] ?> <?= $suggestion['text'] ?>
                    </button>
                </form>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <div class="input-area">
        <form method="POST" action="" style="display:flex; gap:10px; width:100%;" id="chatForm">
            <textarea name="message" id="messageInput" rows="1" 
                      placeholder="اسألني أي شيء... " 
                      required
                      oninput="autoResize(this)"></textarea>
            <button type="submit" class="send-btn" id="sendBtn">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>

    <button class="scroll-top" id="scrollTopBtn" onclick="scrollToTop()">
        <i class="fas fa-chevron-up"></i>
    </button>

    <script>
        function autoResize(el) {
            el.style.height = '48px';
            el.style.height = Math.min(el.scrollHeight, 120) + 'px';
        }

        function scrollToBottom() {
            document.getElementById('chatContainer').scrollTop = document.getElementById('chatContainer').scrollHeight;
        }

        function scrollToTop() {
            document.getElementById('chatContainer').scrollTop = 0;
        }

        function showTyping() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) { indicator.style.display = 'flex'; scrollToBottom(); }
        }

        function hideTyping() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) { indicator.style.display = 'none'; }
        }

        const chatContainer = document.getElementById('chatContainer');
        const scrollBtn = document.getElementById('scrollTopBtn');

        chatContainer.addEventListener('scroll', function() {
            if (this.scrollTop > 200) { scrollBtn.classList.add('visible'); }
            else { scrollBtn.classList.remove('visible'); }
        });

        document.getElementById('chatForm').addEventListener('submit', function(e) {
            const input = document.getElementById('messageInput');
            if (!input.value.trim()) { e.preventDefault(); return; }
            showTyping();
            document.getElementById('sendBtn').disabled = true;
            setTimeout(() => { document.getElementById('sendBtn').disabled = false; }, 5000);
        });

        document.getElementById('messageInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('chatForm').submit();
            }
        });

        window.addEventListener('load', function() { scrollToBottom(); setTimeout(hideTyping, 500); });

        const observer = new MutationObserver(function() { scrollToBottom(); });
        observer.observe(chatContainer, { childList: true, subtree: true });

        document.getElementById('chatForm').addEventListener('submit', function() {
            setTimeout(() => { document.getElementById('messageInput').style.height = '48px'; }, 100);
        });

        console.log('🤖 المدرب الذكي - Gemini 2.5 Flash');
        console.log('✅ جاهز للإجابة على أي سؤال بإجابات غير محدودة!');
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>