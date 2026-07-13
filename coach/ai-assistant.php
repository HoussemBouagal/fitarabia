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

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'مدرب';

// ============================================================
// جلب بيانات المدرب
// ============================================================
$coach = null;
$coachId = null;

try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.email, u.phone, u.full_name 
        FROM coaches c
        JOIN users u ON c.user_id = u.id
        WHERE c.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $coach = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$coach) {
        $coach = [
            'id' => 1,
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => '',
            'specialization' => 'كرة القدم',
            'club' => 'شبيبة عنابة',
            'city' => 'عنابة',
            'wilaya' => 'عنابة',
            'experience_years' => 5
        ];
    }
    $coachId = $coach['id'];
} catch (PDOException $e) {
    $coach = [
        'id' => 1,
        'user_id' => $userId,
        'first_name' => $userName,
        'last_name' => '',
        'specialization' => 'كرة القدم',
        'club' => 'شبيبة عنابة',
        'city' => 'عنابة',
        'wilaya' => 'عنابة',
        'experience_years' => 5
    ];
    $coachId = 1;
}

// ============================================================
// إعدادات Gemini API
// ============================================================
const GEMINI_API_KEY = "ضع_مفتاحك_هنا"; // استخدم مفتاحك الحقيقي
const GEMINI_MODEL = "gemini-2.5-flash";
const GEMINI_API_URL = "https://generativelanguage.googleapis.com/v1beta/models/" . GEMINI_MODEL . ":generateContent";

// ============================================================
// دالة استدعاء Gemini API
// ============================================================
function callGeminiAPI($prompt, $userContext = null, $chatHistory = []) {
    $apiKey = GEMINI_API_KEY;
    $url = GEMINI_API_URL . "?key=" . $apiKey;
    
    // بناء سياق المدرب
    $systemPrompt = "أنت مساعد ذكي متخصص في تدريب كرة القدم والرياضة.\n";
    $systemPrompt .= "اسمك هو 'المساعد الذكي' وتتحدث بطلاقة باللغة العربية.\n\n";
    $systemPrompt .= "تعليمات مهمة:\n";
    $systemPrompt .= "1. كن ودوداً ومحفزاً ومشجعاً\n";
    $systemPrompt .= "2. قدم نصائح تدريبية عملية وقابلة للتنفيذ\n";
    $systemPrompt .= "3. ساعد في تطوير استراتيجيات الفريق والخطط التكتيكية\n";
    $systemPrompt .= "4. قدم نصائح لتحسين أداء اللاعبين\n";
    $systemPrompt .= "5. استخدم الإيموجي المناسب لجعل المحادثة ودية\n";
    $systemPrompt .= "6. إذا سأل عن شيء خارج نطاق التدريب الرياضي، أعد توجيهه بلطف\n\n";
    
    if ($userContext) {
        $systemPrompt .= "معلومات المدرب:\n";
        if (!empty($userContext['name'])) {
            $systemPrompt .= "- الاسم: " . $userContext['name'] . "\n";
        }
        if (!empty($userContext['specialization'])) {
            $systemPrompt .= "- التخصص: " . $userContext['specialization'] . "\n";
        }
        if (!empty($userContext['club'])) {
            $systemPrompt .= "- النادي: " . $userContext['club'] . "\n";
        }
        if (!empty($userContext['experience'])) {
            $systemPrompt .= "- سنوات الخبرة: " . $userContext['experience'] . "\n";
        }
        if (!empty($userContext['city'])) {
            $systemPrompt .= "- المدينة: " . $userContext['city'] . "\n";
        }
        $systemPrompt .= "\nاستخدم هذه المعلومات لتخصيص إجاباتك.\n";
    }
    
    $systemPrompt .= "\nتنسيق الإجابة: استخدم **للنصوص المهمة**، واستخدم الإيموجي المناسب، وقدم إجابات منظمة وواضحة.";
    
    // بناء المحادثة
    $contents = [];
    $fullPrompt = $systemPrompt . "\n\nسؤال المدرب: " . $prompt;
    
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $fullPrompt]]
    ];
    
    if (!empty($chatHistory)) {
        $recentHistory = array_slice($chatHistory, -10);
        $conversationContext = "سجل المحادثة السابقة:\n";
        foreach ($recentHistory as $msg) {
            $role = $msg['role'] === 'user' ? 'المدرب' : 'المساعد';
            $conversationContext .= $role . ": " . $msg['text'] . "\n";
        }
        $contents = [
            [
                'role' => 'user',
                'parts' => [['text' => $systemPrompt . "\n\n" . $conversationContext . "\nسؤال المدرب الحالي: " . $prompt]]
            ]
        ];
    }
    
    $data = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 2048,
            'stopSequences' => []
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError || $httpCode !== 200) {
        error_log("API Error: " . ($curlError ?: "HTTP $httpCode"));
        return null;
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        return trim($result['candidates'][0]['content']['parts'][0]['text']);
    }
    
    return null;
}

// ============================================================
// دوال مساعدة
// ============================================================
function buildUserContext($coach) {
    if (!$coach) return null;
    
    return [
        'name' => $coach['full_name'] ?? $coach['first_name'] ?? null,
        'specialization' => $coach['specialization'] ?? null,
        'club' => $coach['club'] ?? null,
        'experience' => $coach['experience_years'] ?? null,
        'city' => $coach['city'] ?? null,
        'wilaya' => $coach['wilaya'] ?? null
    ];
}

function getFallbackResponse($userName = null) {
    $fallbacks = [
        "مرحباً! 👋 شكراً لسؤالك. دعني أسألك سؤالاً بسيطاً لأفهم احتياجاتك التدريبية بشكل أفضل:\n\n**ما هو التحدي الأكبر الذي تواجهه حالياً مع فريقك؟**\n\nأخبرني وسأقدم لك نصائح مخصصة! 🏆",
        "أهلاً بك! 🌟\n\nسؤال رائع! قبل أن أعطيك إجابة مفصلة، أخبرني:\n\n**ما هي أهدافك التدريبية للفترة القادمة؟**\n\nسأساعدك في تحقيقها بخطوات عملية! ⚽",
        "مرحباً! 👋\n\nلاحظت أنك مهتم بتطوير فريقك. دعني أسألك:\n\n**ما هو أسلوب اللعب الذي تفضله لفريقك؟**\n\nهذا يساعدني في تقديم نصائح تكتيكية مناسبة! 💪"
    ];
    
    if ($userName) {
        $fallbacks[0] = "مرحباً $userName! 👋 شكراً لسؤالك. دعني أسألك سؤالاً بسيطاً لأفهم احتياجاتك التدريبية بشكل أفضل:\n\n**ما هو التحدي الأكبر الذي تواجهه حالياً مع فريقك؟**\n\nأخبرني وسأقدم لك نصائح مخصصة! 🏆";
    }
    
    return $fallbacks[array_rand($fallbacks)];
}

// ============================================================
// معالجة الطلب
// ============================================================
$response = '';
$userContext = buildUserContext($coach);

// جلب سجل المحادثة من الجلسة
if (!isset($_SESSION['ai_coach_chat_history'])) {
    $_SESSION['ai_coach_chat_history'] = [];
}

$chatHistory = $_SESSION['ai_coach_chat_history'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $userMessage = trim($_POST['message']);
    
    if (!empty($userMessage)) {
        $chatHistory[] = ['role' => 'user', 'text' => $userMessage];
        
        $apiResponse = callGeminiAPI($userMessage, $userContext, $chatHistory);
        
        if ($apiResponse) {
            $response = $apiResponse;
        } else {
            $response = getFallbackResponse($coach['first_name'] ?? null);
        }
        
        $chatHistory[] = ['role' => 'ai', 'text' => $response];
        
        if (count($chatHistory) > 50) {
            $chatHistory = array_slice($chatHistory, -50);
        }
        $_SESSION['ai_coach_chat_history'] = $chatHistory;
        
        header("Location: ai-assistant.php");
        exit();
    }
}

// معالجة مسح المحادثة
if (isset($_GET['clear'])) {
    $_SESSION['ai_coach_chat_history'] = [];
    $chatHistory = [];
    header("Location: ai-assistant.php");
    exit();
}

// الأسئلة المقترحة للمدرب
$suggestions = [
    ['icon' => '📋', 'text' => 'خطة تدريب', 'query' => 'كيف يمكنني تحسين خطة تدريب فريقي؟'],
    ['icon' => '⚽', 'text' => 'تكتيكات', 'query' => 'ما هي أفضل التكتيكات الهجومية في كرة القدم؟'],
    ['icon' => '💪', 'text' => 'لياقة بدنية', 'query' => 'كيف أحسن مستوى اللياقة البدنية للاعبين؟'],
    ['icon' => '🧠', 'text' => 'إدارة الفريق', 'query' => 'نصائح لإدارة الفريق وتحفيز اللاعبين'],
    ['icon' => '🏆', 'text' => 'استراتيجيات', 'query' => 'كيف أطور استراتيجية فريقي للمباريات؟'],
    ['icon' => '🩹', 'text' => 'إصابات', 'query' => 'كيف أتعامل مع إصابات اللاعبين في التدريب؟']
];

$showSuggestions = count($chatHistory) <= 2;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المساعد الذكي | FitArabia</title>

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
            display: flex;
            flex-direction: column;
        }

        /* ===== HEADER ===== */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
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
            color: #81c784;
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

        .ai-badge {
            background: linear-gradient(135deg, #1a237e, #283593);
            color: #90caf9;
            font-size: 0.65rem;
            padding: 2px 12px;
            border-radius: 20px;
            font-weight: 600;
            border: 1px solid rgba(144, 202, 249, 0.15);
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

        /* ===== CHAT ===== */
        .chat-container {
            flex: 1;
            padding: 8px 0 16px;
            min-height: 400px;
            max-height: calc(100vh - 380px);
            overflow-y: auto;
            scroll-behavior: smooth;
        }

        .chat-container::-webkit-scrollbar {
            width: 4px;
        }
        .chat-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.03);
        }
        .chat-container::-webkit-scrollbar-thumb {
            background: #2d8f47;
            border-radius: 10px;
        }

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

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.user {
            background: linear-gradient(135deg, #1a5e2a, #2e7d32);
            color: #ffffff;
            margin-left: auto;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 10px rgba(46, 125, 50, 0.15);
        }

        .message.ai {
            background: #1e293b;
            color: #e2e8f0;
            margin-right: auto;
            border-bottom-right-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .message .timestamp {
            font-size: 0.6rem;
            color: #64748b;
            margin-top: 6px;
            display: block;
        }

        .message.user .timestamp {
            color: rgba(255, 255, 255, 0.5);
            text-align: left;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }

        .empty-state .emoji {
            font-size: 4rem;
            display: block;
        }

        .empty-state h4 {
            color: #e2e8f0;
            margin-top: 12px;
            font-size: 1.2rem;
        }

        .empty-state p {
            color: #94a3b8;
            font-size: 0.9rem;
            max-width: 400px;
            margin: 0 auto;
        }

        /* ===== SUGGESTIONS ===== */
        .suggestions-container {
            padding: 4px 0 12px;
        }

        .suggestions-container .label {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-bottom: 8px;
            display: block;
        }

        .suggestions-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 4px 0 8px;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
        }

        .suggestions-scroll::-webkit-scrollbar {
            height: 3px;
        }
        .suggestions-scroll::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.03);
        }
        .suggestions-scroll::-webkit-scrollbar-thumb {
            background: #2d8f47;
            border-radius: 10px;
        }

        .suggestion-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #1e293b;
            border: 1px solid rgba(46, 125, 50, 0.2);
            border-radius: 20px;
            padding: 8px 16px;
            color: #e2e8f0;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.3s;
            white-space: nowrap;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
            flex-shrink: 0;
        }

        .suggestion-btn:hover {
            border-color: #4caf50;
            background: rgba(46, 125, 50, 0.1);
            transform: translateY(-2px);
        }

        /* ===== INPUT AREA ===== */
        .input-area {
            display: flex;
            gap: 10px;
            padding: 12px 16px;
            background: #1e293b;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            position: sticky;
            bottom: 0;
            z-index: 50;
        }

        .input-area textarea {
            flex: 1;
            background: #0f172a;
            border: 1px solid rgba(46, 125, 50, 0.15);
            border-radius: 16px;
            padding: 12px 18px;
            color: #f1f5f9;
            font-size: 0.95rem;
            resize: none;
            min-height: 48px;
            max-height: 120px;
            font-family: 'Tajawal', sans-serif;
            transition: 0.3s;
            line-height: 1.6;
        }

        .input-area textarea:focus {
            outline: none;
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
            background: #0a0f1a;
        }

        .input-area textarea::placeholder {
            color: #64748b;
        }

        .input-area .send-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.2);
        }

        .input-area .send-btn:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 6px 25px rgba(46, 125, 50, 0.3);
        }

        .input-area .send-btn:disabled {
            background: rgba(46, 125, 50, 0.3);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* ===== TYPING INDICATOR ===== */
        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            background: #1e293b;
            border-radius: 18px;
            border-bottom-right-radius: 4px;
            max-width: 85%;
            margin-bottom: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            animation: fadeIn 0.3s ease;
        }

        .typing-indicator .dots {
            display: flex;
            gap: 4px;
        }

        .typing-indicator .dots span {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #4caf50;
            border-radius: 50%;
            animation: dotBounce 1.4s infinite;
        }

        .typing-indicator .dots span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator .dots span:nth-child(3) { animation-delay: 0.4s; }

        @keyframes dotBounce {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.3; }
            30% { transform: translateY(-8px); opacity: 1; }
        }

        .typing-indicator .typing-text {
            color: #94a3b8;
            font-size: 0.85rem;
        }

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
            .header .page-title h2 { font-size: 1.4rem; }
            .main-content { padding: 16px; }
            .message { max-width: 92%; font-size: 0.88rem; padding: 12px 14px; }
            .chat-container { max-height: calc(100vh - 340px); }
            .input-area { padding: 8px 12px; gap: 8px; }
            .input-area textarea { font-size: 0.85rem; padding: 10px 14px; min-height: 42px; }
            .input-area .send-btn { width: 44px; height: 44px; font-size: 1rem; }
            .suggestion-btn { font-size: 0.7rem; padding: 6px 12px; }
            .header .header-actions .btn-icon { width: 38px; height: 38px; }
        }

        @media (max-width: 576px) {
            .header .page-title h2 { font-size: 1.2rem; }
            .header .header-actions .back-btn span { display: none; }
            .message { max-width: 95%; font-size: 0.82rem; padding: 10px 12px; }
            .input-area textarea { font-size: 0.8rem; padding: 8px 12px; min-height: 38px; }
            .suggestions-scroll { gap: 6px; }
            .suggestion-btn { font-size: 0.65rem; padding: 5px 10px; }
            .ai-badge { font-size: 0.55rem; padding: 1px 8px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.03); border-radius: 10px; }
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
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i> الملف الشخصي
        </a>
        <a href="ai-assistant.php" class="nav-item active">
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
        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>🤖 المساعد الذكي</h2>
                    <p>مدربك الشخصي بالذكاء الاصطناعي</p>
                </div>
            </div>
            <div class="header-actions">
                <span class="ai-badge">⚡ Gemini 2.5 Flash</span>
                <?php if (!empty($chatHistory)): ?>
                <a href="?clear=1" class="btn-icon" title="مسح المحادثة" onclick="return confirm('هل أنت متأكد من مسح المحادثة؟')">
                    <i class="fas fa-trash-alt"></i>
                </a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn-icon" title="رجوع">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <!-- ===== CHAT ===== -->
        <div class="chat-container" id="chatContainer">
            <?php if (empty($chatHistory)): ?>
                <div class="empty-state">
                    <span class="emoji">👋</span>
                    <h4>مرحباً! أنا مساعدك الذكي في التدريب</h4>
                    <p>اسألني عن أي شيء يخص تدريب الفريق، التكتيكات، اللياقة البدنية، وإدارة اللاعبين</p>
                </div>
            <?php else: ?>
                <?php foreach ($chatHistory as $msg): ?>
                    <div class="message <?= $msg['role'] === 'user' ? 'user' : 'ai' ?>">
                        <?= nl2br(htmlspecialchars($msg['text'])) ?>
                        <span class="timestamp">
                            <?php if ($msg['role'] === 'ai'): ?>
                                🤖 المساعد الذكي
                            <?php else: ?>
                                👤 أنت
                            <?php endif; ?>
                            • الآن
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- ===== TYPING INDICATOR ===== -->
            <div id="typingIndicator" style="display: none;">
                <div class="typing-indicator">
                    <div class="dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span class="typing-text">يكتب المساعد...</span>
                </div>
            </div>
        </div>

        <!-- ===== SUGGESTIONS ===== -->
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

        <!-- ===== INPUT AREA ===== -->
        <div class="input-area">
            <form method="POST" action="" style="display:flex; gap:10px; width:100%;" id="chatForm">
                <textarea name="message" id="messageInput" rows="1" 
                          placeholder="اسأل عن أي شيء يخص التدريب..." 
                          required
                          oninput="autoResize(this)"></textarea>
                <button type="submit" class="send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>

    </div>

    <script>
        // ============================================================
        // AUTO-RESIZE TEXTAREA
        // ============================================================
        function autoResize(el) {
            el.style.height = '48px';
            el.style.height = Math.min(el.scrollHeight, 120) + 'px';
        }

        // ============================================================
        // SCROLL FUNCTIONS
        // ============================================================
        function scrollToBottom() {
            const container = document.getElementById('chatContainer');
            container.scrollTop = container.scrollHeight;
        }

        // ============================================================
        // TYPING INDICATOR
        // ============================================================
        function showTyping() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.style.display = 'flex';
                scrollToBottom();
            }
        }

        function hideTyping() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.style.display = 'none';
            }
        }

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
        // FORM SUBMIT
        // ============================================================
        document.getElementById('chatForm').addEventListener('submit', function(e) {
            const input = document.getElementById('messageInput');
            if (!input.value.trim()) {
                e.preventDefault();
                return;
            }
            showTyping();
            document.getElementById('sendBtn').disabled = true;
            setTimeout(() => {
                document.getElementById('sendBtn').disabled = false;
            }, 5000);
        });

        // ============================================================
        // ENTER KEY (Shift+Enter = سطر جديد)
        // ============================================================
        document.getElementById('messageInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('chatForm').submit();
            }
        });

        // ============================================================
        // LOAD
        // ============================================================
        window.addEventListener('load', function() {
            scrollToBottom();
            setTimeout(hideTyping, 500);
        });

        // ============================================================
        // MUTATION OBSERVER
        // ============================================================
        const observer = new MutationObserver(function() {
            scrollToBottom();
        });
        observer.observe(document.getElementById('chatContainer'), { childList: true, subtree: true });

        // ============================================================
        // RESET TEXTAREA HEIGHT
        // ============================================================
        document.getElementById('chatForm').addEventListener('submit', function() {
            const input = document.getElementById('messageInput');
            setTimeout(() => {
                input.style.height = '48px';
            }, 100);
        });

        console.log('🤖 FitArabia - AI Assistant');
        console.log('👨‍🏫 Coach:', <?= json_encode($coach['first_name'] ?? $userName) ?>);
        console.log('💬 Messages:', <?= count($chatHistory) ?>);
        console.log('✅ Ready for questions!');
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>