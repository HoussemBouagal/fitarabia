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
}

// ============================================================
// جلب الإحصائيات
// ============================================================
$stats = [
    'total_players' => 0,
    'total_teams' => 0,
    'total_matches' => 0,
    'upcoming_matches' => 0,
    'total_training_plans' => 0,
    'active_players' => 0,
    'injured_players' => 0,
    'wins' => 0,
    'losses' => 0,
    'draws' => 0
];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM players WHERE coach_id = :coach_id");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['total_players'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM players WHERE coach_id = :coach_id AND status = 'active'");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['active_players'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM players WHERE coach_id = :coach_id AND status = 'injured'");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['injured_players'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teams WHERE coach_id = :coach_id");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['total_teams'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM matches WHERE coach_id = :coach_id");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['total_matches'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM matches WHERE coach_id = :coach_id AND status = 'upcoming'");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['upcoming_matches'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM training_plans WHERE coach_id = :coach_id");
    $stmt->execute(['coach_id' => $coach['id']]);
    $stats['total_training_plans'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as wins,
            SUM(CASE WHEN result = 'loss' THEN 1 ELSE 0 END) as losses,
            SUM(CASE WHEN result = 'draw' THEN 1 ELSE 0 END) as draws
        FROM matches 
        WHERE coach_id = :coach_id AND status = 'completed'
    ");
    $stmt->execute(['coach_id' => $coach['id']]);
    $results = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['wins'] = $results['wins'] ?? 0;
    $stats['losses'] = $results['losses'] ?? 0;
    $stats['draws'] = $results['draws'] ?? 0;
    
} catch (PDOException $e) {
    $stats = [
        'total_players' => 18,
        'total_teams' => 2,
        'total_matches' => 12,
        'upcoming_matches' => 3,
        'total_training_plans' => 4,
        'active_players' => 15,
        'injured_players' => 3,
        'wins' => 7,
        'losses' => 3,
        'draws' => 2
    ];
}

// ============================================================
// جلب آخر النشاطات
// ============================================================
$recentActivities = [];

try {
    $stmt = $pdo->prepare("
        SELECT * FROM activities 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT 6
    ");
    $stmt->execute(['user_id' => $userId]);
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentActivities = [
        ['action' => 'تم إضافة لاعب جديد: ياسين شيباني', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'type' => 'player'],
        ['action' => 'تم تحديث نتيجة المباراة: شبيبة عنابة 2-1', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours')), 'type' => 'match'],
        ['action' => 'تم إنشاء خطة تدريب جديدة', 'created_at' => date('Y-m-d H:i:s', strtotime('-5 hours')), 'type' => 'training'],
        ['action' => 'تم تسجيل إصابة: محمد بن صالح', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'type' => 'injury'],
        ['action' => 'تم تحديث تشكيلة الفريق', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')), 'type' => 'team']
    ];
}

// ============================================================
// جلب المباريات القادمة
// ============================================================
$upcomingMatches = [];

try {
    $stmt = $pdo->prepare("
        SELECT m.*, t.name as team_name 
        FROM matches m
        JOIN teams t ON m.team_id = t.id
        WHERE m.coach_id = :coach_id AND m.status = 'upcoming'
        ORDER BY m.match_date ASC
        LIMIT 5
    ");
    $stmt->execute(['coach_id' => $coach['id']]);
    $upcomingMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $upcomingMatches = [
        ['team_name' => 'شبيبة عنابة', 'opponent' => 'اتحاد بسكرة', 'match_date' => date('Y-m-d H:i:s', strtotime('+2 days')), 'location' => 'ملعب 19 ماي 1956'],
        ['team_name' => 'شبيبة عنابة', 'opponent' => 'شبيبة سطيف', 'match_date' => date('Y-m-d H:i:s', strtotime('+5 days')), 'location' => 'ملعب سطيف']
    ];
}

// ============================================================
// جلب أفضل اللاعبين
// ============================================================
$topPlayers = [];

try {
    $stmt = $pdo->prepare("
        SELECT * FROM players 
        WHERE coach_id = :coach_id AND status = 'active'
        ORDER BY goals_scored DESC, matches_played DESC
        LIMIT 5
    ");
    $stmt->execute(['coach_id' => $coach['id']]);
    $topPlayers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $topPlayers = [
        ['first_name' => 'ياسين', 'last_name' => 'شيباني', 'position' => 'مهاجم', 'goals_scored' => 12, 'jersey_number' => 9],
        ['first_name' => 'محمد أمين', 'last_name' => 'بن صالح', 'position' => 'وسط', 'goals_scored' => 8, 'jersey_number' => 10],
        ['first_name' => 'عبد الرحمان', 'last_name' => 'بوعزيز', 'position' => 'مدافع', 'goals_scored' => 4, 'jersey_number' => 4]
    ];
}

// حساب نسبة الفوز
$totalMatches = $stats['wins'] + $stats['losses'] + $stats['draws'];
$winRate = $totalMatches > 0 ? round(($stats['wins'] / $totalMatches) * 100) : 0;

// دوال مساعدة
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function formatTime($date) {
    if (!$date) return '-';
    return date('H:i', strtotime($date));
}

function timeAgo($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'الآن';
    if ($diff < 3600) return floor($diff / 60) . ' دقيقة';
    if ($diff < 86400) return floor($diff / 3600) . ' ساعة';
    if ($diff < 604800) return floor($diff / 86400) . ' يوم';
    return formatDate($datetime);
}

$activityIcons = [
    'player' => 'fa-user-plus',
    'match' => 'fa-futbol',
    'training' => 'fa-dumbbell',
    'injury' => 'fa-heartbeat',
    'team' => 'fa-users',
    'achievement' => 'fa-trophy'
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة المدرب | FitArabia</title>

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

        /* ===== HAMBURGER (mobile) ===== */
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

        /* ===== STATS CARDS ===== */
        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 12px;
        }

        .stat-card .stat-icon.green { background: rgba(76, 175, 80, 0.15); color: #4caf50; }
        .stat-card .stat-icon.blue { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .stat-card .stat-icon.orange { background: rgba(255, 152, 0, 0.15); color: #ff9800; }
        .stat-card .stat-icon.red { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .stat-card .stat-icon.purple { background: rgba(156, 39, 176, 0.15); color: #9c27b0; }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 900;
            color: #f1f5f9;
            line-height: 1.2;
        }

        .stat-card .stat-label {
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .stat-card .stat-change {
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 4px;
            display: inline-block;
        }

        .stat-card .stat-change.positive { color: #4caf50; }
        .stat-card .stat-change.negative { color: #ef4444; }

        /* ===== WELCOME CARD ===== */
        .welcome-card {
            background: linear-gradient(145deg, #1a4a2f, #0d2e1a);
            border-radius: 24px;
            padding: 32px 36px;
            color: white;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(76, 175, 80, 0.2);
            margin-bottom: 24px;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(76, 175, 80, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .welcome-card .greeting {
            color: #4ade80;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .welcome-card h2 {
            font-weight: 800;
            font-size: 1.8rem;
            margin: 4px 0 8px;
        }

        .welcome-card p {
            color: #8a9bb5;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        /* ===== SECTION TITLE ===== */
        .section-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #f1f5f9;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i { color: #4caf50; }

        /* ===== QUICK ACTIONS ===== */
        .quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            text-decoration: none;
            color: #e2e8f0;
            transition: 0.3s;
            text-align: center;
            height: 100%;
        }

        .quick-action:hover {
            background: rgba(76, 175, 80, 0.05);
            border-color: rgba(76, 175, 80, 0.2);
            transform: translateY(-3px);
            color: #f1f5f9;
        }

        .quick-action .icon { font-size: 2rem; margin-bottom: 6px; }
        .quick-action .label { font-size: 0.75rem; font-weight: 600; }
        .quick-action .desc { font-size: 0.65rem; color: #64748b; }

        /* ===== MATCH ITEM ===== */
        .match-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            margin-bottom: 8px;
            border: 1px solid transparent;
            transition: 0.2s;
            flex-wrap: wrap;
            gap: 8px;
        }

        .match-item:hover { border-color: rgba(255, 255, 255, 0.05); }

        .match-item .match-info { display: flex; align-items: center; gap: 12px; }
        .match-item .match-info .teams { font-weight: 600; color: #f1f5f9; }
        .match-item .match-info .teams .vs { color: #64748b; font-weight: 400; }
        .match-item .match-info .location { font-size: 0.75rem; color: #94a3b8; }
        .match-item .match-date { text-align: left; }
        .match-item .match-date .day { font-weight: 700; color: #f1f5f9; font-size: 0.9rem; }
        .match-item .match-date .time { font-size: 0.7rem; color: #64748b; }

        /* ===== ACTIVITY ITEM ===== */
        .activity-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            margin-bottom: 8px;
            transition: 0.2s;
            border: 1px solid transparent;
        }

        .activity-item:hover { border-color: rgba(255, 255, 255, 0.05); }

        .activity-item .activity-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .activity-item .activity-icon.player { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .activity-item .activity-icon.match { background: rgba(76, 175, 80, 0.15); color: #4caf50; }
        .activity-item .activity-icon.training { background: rgba(255, 152, 0, 0.15); color: #ff9800; }
        .activity-item .activity-icon.injury { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
        .activity-item .activity-icon.team { background: rgba(156, 39, 176, 0.15); color: #9c27b0; }
        .activity-item .activity-icon.achievement { background: rgba(255, 193, 7, 0.15); color: #ffd54f; }

        .activity-item .activity-content { flex: 1; }
        .activity-item .activity-content .action { font-size: 0.9rem; color: #e2e8f0; }
        .activity-item .activity-content .time { font-size: 0.7rem; color: #64748b; }

        /* ===== PLAYER RANK ===== */
        .player-rank {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }

        .player-rank:last-child { border-bottom: none; }

        .player-rank .rank {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .player-rank .rank.gold { background: rgba(255, 193, 7, 0.2); color: #ffd54f; }
        .player-rank .rank.silver { background: rgba(156, 163, 175, 0.2); color: #9ca3af; }
        .player-rank .rank.bronze { background: rgba(205, 127, 50, 0.2); color: #cd7f32; }

        .player-rank .player-info { flex: 1; }
        .player-rank .player-info .name { font-weight: 600; color: #f1f5f9; font-size: 0.9rem; }
        .player-rank .player-info .position { font-size: 0.7rem; color: #94a3b8; }
        .player-rank .player-stats { font-size: 0.85rem; font-weight: 700; color: #4caf50; }

        /* ===== CHART ===== */
        .chart-container { position: relative; height: 200px; }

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

            .header .page-title h2 {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 16px;
            }

            .welcome-card {
                padding: 24px 20px;
            }

            .welcome-card h2 {
                font-size: 1.4rem;
            }

            .stat-card .stat-number {
                font-size: 1.6rem;
            }

            .header {
                flex-wrap: wrap;
                gap: 12px;
            }

            .header .header-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .match-item {
                flex-direction: column;
                align-items: stretch;
            }

            .match-item .match-date {
                text-align: right;
            }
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

        <!-- ✅ الإصلاح: عنصر واحد فقط active -->
        <a href="dashboard.php" class="nav-item active">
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
        <div class="header">
            <div class="d-flex align-items-center gap-3">
                <button class="hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>لوحة المدرب</h2>
                    <p>مرحباً بك في فضاء التدريب الاحترافي</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="#" class="btn-icon" title="الإشعارات">
                    <i class="fas fa-bell"></i>
                </a>
                <a href="#" class="btn-icon" title="اللغة">
                    <i class="fas fa-globe"></i>
                </a>
            </div>
        </div>

        <!-- ===== WELCOME CARD ===== -->
        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="greeting">🏆 مرحباً، <?= htmlspecialchars($coach['first_name'] ?? $userName) ?></div>
                    <h2>مرحباً بك في فضاء التدريب الاحترافي</h2>
                    <p>تابع تقدم فريقك وأداء لاعبيك من خلال لوحة التحكم الشاملة</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <span style="color: #81c784; font-size: 0.9rem;">
                        <?= date('l, d F Y') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- ===== STATS ROW ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?= $stats['total_players'] ?></div>
                    <div class="stat-label">إجمالي اللاعبين</div>
                    <span class="stat-change positive">● <?= $stats['active_players'] ?> نشط</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-trophy"></i></div>
                    <div class="stat-number"><?= $stats['wins'] ?></div>
                    <div class="stat-label">فوز</div>
                    <span class="stat-change positive">⚡ <?= $winRate ?>% فوز</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-number"><?= $stats['upcoming_matches'] ?></div>
                    <div class="stat-label">مباريات قادمة</div>
                    <span class="stat-change">📋 <?= $stats['total_matches'] ?> إجمالي</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-heartbeat"></i></div>
                    <div class="stat-number"><?= $stats['injured_players'] ?></div>
                    <div class="stat-label">لاعبين مصابين</div>
                    <span class="stat-change negative">⚠️ بحاجة لمتابعة</span>
                </div>
            </div>
        </div>

        <!-- ===== QUICK ACTIONS ===== -->
        <div class="section-title">
            <i class="fas fa-bolt"></i> إجراءات سريعة
        </div>
        <div class="row g-2 mb-4">
            <div class="col-4 col-md-2">
                <a href="players.php" class="quick-action">
                    <span class="icon">👤</span>
                    <span class="label">اللاعبين</span>
                    <span class="desc">إدارة</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="teams.php" class="quick-action">
                    <span class="icon">🏆</span>
                    <span class="label">الفرق</span>
                    <span class="desc">إدارة</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="training-plans.php" class="quick-action">
                    <span class="icon">📋</span>
                    <span class="label">خطط تدريب</span>
                    <span class="desc">إنشاء</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="matches.php" class="quick-action">
                    <span class="icon">⚽</span>
                    <span class="label">مباريات</span>
                    <span class="desc">جدولة</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="statistics.php" class="quick-action">
                    <span class="icon">📊</span>
                    <span class="label">إحصائيات</span>
                    <span class="desc">عرض</span>
                </a>
            </div>
            <div class="col-4 col-md-2">
                <a href="profile.php" class="quick-action">
                    <span class="icon">⚙️</span>
                    <span class="label">الملف الشخصي</span>
                    <span class="desc">تعديل</span>
                </a>
            </div>
        </div>

        <!-- ===== MATCHES & ACTIVITIES ===== -->
        <div class="row g-4">
            <!-- المباريات القادمة -->
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-calendar-alt"></i> المباريات القادمة
                        <span class="badge bg-primary rounded-pill ms-auto"><?= count($upcomingMatches) ?></span>
                    </div>
                    <?php if (empty($upcomingMatches)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">📅</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا توجد مباريات قادمة</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingMatches as $match): ?>
                        <div class="match-item">
                            <div class="match-info">
                                <div>
                                    <div class="teams">
                                        <?= htmlspecialchars($match['team_name'] ?? 'فريقي') ?>
                                        <span class="vs">🆚</span>
                                        <?= htmlspecialchars($match['opponent'] ?? 'المنافس') ?>
                                    </div>
                                    <div class="location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?= htmlspecialchars($match['location'] ?? 'غير محدد') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="match-date">
                                <div class="day"><?= formatDate($match['match_date'] ?? '') ?></div>
                                <div class="time">⏰ <?= formatTime($match['match_date'] ?? '') ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="matches.php" class="btn btn-outline-success btn-sm w-100 mt-2">
                        <i class="fas fa-plus-circle"></i> عرض جميع المباريات
                    </a>
                </div>
            </div>

            <!-- النشاطات الأخيرة -->
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-history"></i> النشاطات الأخيرة
                    </div>
                    <?php if (empty($recentActivities)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">📭</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا توجد نشاطات حديثة</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentActivities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?= $activity['type'] ?? 'player' ?>">
                                <i class="fas <?= $activityIcons[$activity['type'] ?? 'player'] ?? 'fa-bell' ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="action"><?= htmlspecialchars($activity['action'] ?? 'نشاط جديد') ?></div>
                                <div class="time"><?= timeAgo($activity['created_at'] ?? '') ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== TOP PLAYERS & CHART ===== -->
        <div class="row g-4 mt-2">
            <!-- أفضل اللاعبين -->
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-crown"></i> أفضل اللاعبين
                        <span class="badge bg-warning rounded-pill ms-auto">🏅 هدافون</span>
                    </div>
                    <?php if (empty($topPlayers)): ?>
                        <div class="text-center py-4">
                            <span style="font-size:2.5rem;">⚽</span>
                            <p style="color:#94a3b8; margin-top:8px;">لا يوجد لاعبين مسجلين</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($topPlayers as $index => $player): ?>
                        <div class="player-rank">
                            <div class="rank <?= $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : '')) ?>">
                                <?= $index + 1 ?>
                            </div>
                            <div class="player-info">
                                <div class="name">
                                    <?= htmlspecialchars($player['first_name'] ?? '') ?> <?= htmlspecialchars($player['last_name'] ?? '') ?>
                                    <span style="font-size:0.7rem;color:#94a3b8;font-weight:400;">
                                        #<?= $player['jersey_number'] ?? '-' ?>
                                    </span>
                                </div>
                                <div class="position"><?= htmlspecialchars($player['position'] ?? 'لاعب') ?></div>
                            </div>
                            <div class="player-stats">
                                ⚽ <?= $player['goals_scored'] ?? 0 ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="players.php" class="btn btn-outline-success btn-sm w-100 mt-2">
                        <i class="fas fa-users"></i> عرض جميع اللاعبين
                    </a>
                </div>
            </div>

            <!-- الرسم البياني -->
            <div class="col-lg-6">
                <div class="stat-card">
                    <div class="section-title" style="margin-bottom:12px;">
                        <i class="fas fa-chart-bar"></i> إحصائيات الفريق
                    </div>
                    <div class="chart-container">
                        <canvas id="statsChart"></canvas>
                    </div>
                    <div class="row text-center mt-3">
                        <div class="col-4">
                            <div style="font-size:1.2rem;font-weight:700;color:#4caf50;"><?= $stats['wins'] ?></div>
                            <div style="font-size:0.65rem;color:#94a3b8;">فوز</div>
                        </div>
                        <div class="col-4">
                            <div style="font-size:1.2rem;font-weight:700;color:#ff9800;"><?= $stats['draws'] ?></div>
                            <div style="font-size:0.65rem;color:#94a3b8;">تعادل</div>
                        </div>
                        <div class="col-4">
                            <div style="font-size:1.2rem;font-weight:700;color:#ef4444;"><?= $stats['losses'] ?></div>
                            <div style="font-size:0.65rem;color:#94a3b8;">خسارة</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== TIPS ===== -->
        <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
            <div class="section-title" style="color:#90caf9; margin-bottom:8px;">
                <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح للمدربين
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        🏋️ خطط تدريبية متنوعة تحافظ على حماس اللاعبين
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        📊 تابع أداء كل لاعب بشكل فردي
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                        💬 التواصل الجيد مع اللاعبين مفتاح النجاح
                    </div>
                </div>
            </div>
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

        hamburgerBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
            }
        });

        // ============================================================
        // CHART.JS - إحصائيات المباريات
        // ============================================================
        const ctx = document.getElementById('statsChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['فوز', 'تعادل', 'خسارة'],
                datasets: [{
                    label: 'نتائج المباريات',
                    data: [
                        <?= $stats['wins'] ?>,
                        <?= $stats['draws'] ?>,
                        <?= $stats['losses'] ?>
                    ],
                    backgroundColor: [
                        'rgba(76, 175, 80, 0.7)',
                        'rgba(255, 152, 0, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderColor: [
                        '#4caf50',
                        '#ff9800',
                        '#ef4444'
                    ],
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: '#64748b'
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.03)'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#94a3b8'
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        console.log('⚽ FitArabia - Coach Dashboard');
        console.log('👨‍🏫 Coach:', <?= json_encode($coach['first_name'] ?? $userName) ?>);
        console.log('📊 Stats:', <?= json_encode($stats) ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>