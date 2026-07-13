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
    // جدول coaches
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
    
    // جدول teams
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teams (
            id INT PRIMARY KEY AUTO_INCREMENT,
            coach_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            sport_type VARCHAR(50) NOT NULL,
            category VARCHAR(50),
            city VARCHAR(50),
            wilaya VARCHAR(50),
            club VARCHAR(100),
            logo VARCHAR(255),
            founded_year YEAR,
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
            INDEX idx_coach_id (coach_id),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // جدول matches
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS matches (
            id INT PRIMARY KEY AUTO_INCREMENT,
            coach_id INT NOT NULL,
            team_id INT NOT NULL,
            opponent VARCHAR(100) NOT NULL,
            match_type ENUM('friendly', 'league', 'cup', 'tournament') DEFAULT 'friendly',
            match_date DATETIME NOT NULL,
            location VARCHAR(150),
            stadium VARCHAR(150),
            home_away ENUM('home', 'away') DEFAULT 'home',
            team_score INT DEFAULT 0,
            opponent_score INT DEFAULT 0,
            result ENUM('win', 'loss', 'draw', 'pending') DEFAULT 'pending',
            status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
            INDEX idx_coach_id (coach_id),
            INDEX idx_team_id (team_id),
            INDEX idx_status (status)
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
    $coachId = 1;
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

// === حذف مباراة ===
if (isset($_GET['delete']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $matchId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT opponent FROM matches WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $matchId, 'coach_id' => $coachId]);
        $match = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($match) {
            $stmt = $pdo->prepare("DELETE FROM matches WHERE id = :id AND coach_id = :coach_id");
            $stmt->execute(['id' => $matchId, 'coach_id' => $coachId]);
            $message = '✅ تم حذف المباراة ضد "' . htmlspecialchars($match['opponent']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ المباراة غير موجودة';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        error_log("Delete match error: " . $e->getMessage());
        $message = '❌ حدث خطأ في حذف المباراة';
        $messageType = 'danger';
    }
}

// === إضافة مباراة جديدة ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_match'])) {
    $teamId = !empty($_POST['team_id']) ? (int)$_POST['team_id'] : null;
    $opponent = trim(htmlspecialchars($_POST['opponent'] ?? ''));
    $matchType = in_array($_POST['match_type'] ?? '', ['friendly', 'league', 'cup', 'tournament']) ? $_POST['match_type'] : 'friendly';
    $matchDate = $_POST['match_date'] ?? '';
    $matchTime = $_POST['match_time'] ?? '18:00';
    $location = trim(htmlspecialchars($_POST['location'] ?? ''));
    $stadium = trim(htmlspecialchars($_POST['stadium'] ?? ''));
    $homeAway = in_array($_POST['home_away'] ?? '', ['home', 'away']) ? $_POST['home_away'] : 'home';
    $notes = trim(htmlspecialchars($_POST['notes'] ?? ''));
    
    // Validate date
    if (empty($teamId) || empty($opponent) || empty($matchDate)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } elseif (!strtotime($matchDate)) {
        $message = '❌ التاريخ غير صحيح';
        $messageType = 'danger';
    } else {
        try {
            // Check if team exists
            $stmt = $pdo->prepare("SELECT id FROM teams WHERE id = :team_id AND coach_id = :coach_id");
            $stmt->execute(['team_id' => $teamId, 'coach_id' => $coachId]);
            if (!$stmt->fetch()) {
                $message = '❌ الفريق غير موجود أو لا يتبع لك';
                $messageType = 'danger';
            } else {
                $datetime = $matchDate . ' ' . $matchTime . ':00';
                
                $stmt = $pdo->prepare("
                    INSERT INTO matches (
                        coach_id, team_id, opponent, match_type, match_date, 
                        location, stadium, home_away, status, notes
                    ) VALUES (
                        :coach_id, :team_id, :opponent, :match_type, :match_date,
                        :location, :stadium, :home_away, 'upcoming', :notes
                    )
                ");
                $stmt->execute([
                    'coach_id' => $coachId,
                    'team_id' => $teamId,
                    'opponent' => $opponent,
                    'match_type' => $matchType,
                    'match_date' => $datetime,
                    'location' => $location,
                    'stadium' => $stadium,
                    'home_away' => $homeAway,
                    'notes' => $notes
                ]);
                $message = '✅ تم إضافة المباراة ضد "' . htmlspecialchars($opponent) . '" بنجاح';
                $messageType = 'success';
                
                // Refresh to show new match
                header("Location: matches.php?success=1");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Add match error: " . $e->getMessage());
            $message = '❌ حدث خطأ في إضافة المباراة';
            $messageType = 'danger';
        }
    }
}

// === تحديث نتيجة مباراة ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_result'])) {
    $matchId = (int)$_POST['match_id'];
    $teamScore = max(0, (int)($_POST['team_score'] ?? 0));
    $opponentScore = max(0, (int)($_POST['opponent_score'] ?? 0));
    
    if ($teamScore > $opponentScore) {
        $result = 'win';
    } elseif ($teamScore < $opponentScore) {
        $result = 'loss';
    } else {
        $result = 'draw';
    }
    
    try {
        // Verify match exists and belongs to coach
        $stmt = $pdo->prepare("SELECT id FROM matches WHERE id = :id AND coach_id = :coach_id AND status = 'upcoming'");
        $stmt->execute(['id' => $matchId, 'coach_id' => $coachId]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("
                UPDATE matches SET 
                    team_score = :team_score,
                    opponent_score = :opponent_score,
                    result = :result,
                    status = 'completed',
                    updated_at = NOW()
                WHERE id = :id AND coach_id = :coach_id
            ");
            $stmt->execute([
                'id' => $matchId,
                'coach_id' => $coachId,
                'team_score' => $teamScore,
                'opponent_score' => $opponentScore,
                'result' => $result
            ]);
            $message = '✅ تم تحديث نتيجة المباراة بنجاح';
            $messageType = 'success';
            
            header("Location: matches.php?updated=1");
            exit();
        } else {
            $message = '❌ المباراة غير موجودة أو تم إنهاؤها بالفعل';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        error_log("Update result error: " . $e->getMessage());
        $message = '❌ حدث خطأ في تحديث النتيجة';
        $messageType = 'danger';
    }
}

// ============================================================
// جلب بيانات المباريات
// ============================================================
$matches = [];
$totalMatches = 0;
$upcomingMatches = 0;
$ongoingMatches = 0;
$completedMatches = 0;
$cancelledMatches = 0;

try {
    $stmt = $pdo->prepare("
        SELECT m.*, t.name as team_name 
        FROM matches m
        JOIN teams t ON m.team_id = t.id
        WHERE m.coach_id = :coach_id 
        ORDER BY m.match_date DESC
    ");
    $stmt->execute(['coach_id' => $coachId]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalMatches = count($matches);
    foreach ($matches as $match) {
        switch ($match['status']) {
            case 'upcoming': $upcomingMatches++; break;
            case 'ongoing': $ongoingMatches++; break;
            case 'completed': $completedMatches++; break;
            case 'cancelled': $cancelledMatches++; break;
        }
    }
    
} catch (PDOException $e) {
    error_log("Fetch matches error: " . $e->getMessage());
    $matches = [];
}

// ============================================================
// الحصول على مباراة واحدة للعرض (AJAX)
// ============================================================
if (isset($_GET['get_match']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $matchId = (int)$_GET['id'];
    $singleMatch = null;
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, t.name as team_name 
            FROM matches m
            JOIN teams t ON m.team_id = t.id
            WHERE m.id = :id AND m.coach_id = :coach_id
        ");
        $stmt->execute(['id' => $matchId, 'coach_id' => $coachId]);
        $singleMatch = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Fetch single match error: " . $e->getMessage());
        $singleMatch = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleMatch) {
            // Sanitize output for JSON
            $singleMatch['team_name'] = htmlspecialchars($singleMatch['team_name']);
            $singleMatch['opponent'] = htmlspecialchars($singleMatch['opponent']);
            $singleMatch['location'] = htmlspecialchars($singleMatch['location'] ?? '');
            $singleMatch['stadium'] = htmlspecialchars($singleMatch['stadium'] ?? '');
            $singleMatch['notes'] = htmlspecialchars($singleMatch['notes'] ?? '');
            
            echo json_encode(['success' => true, 'match' => $singleMatch]);
        } else {
            echo json_encode(['success' => false, 'message' => 'المباراة غير موجودة']);
        }
        exit();
    }
}

// ============================================================
// دوال مساعدة
// ============================================================
function getMatchTypeBadge($type) {
    $badges = [
        'friendly' => '<span class="badge bg-info">ودية</span>',
        'league' => '<span class="badge bg-primary">دوري</span>',
        'cup' => '<span class="badge bg-warning text-dark">كأس</span>',
        'tournament' => '<span class="badge bg-danger">بطولة</span>'
    ];
    return $badges[$type] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getMatchStatusBadge($status) {
    $badges = [
        'upcoming' => '<span class="badge bg-primary">قادمة</span>',
        'ongoing' => '<span class="badge bg-warning text-dark">جارية</span>',
        'completed' => '<span class="badge bg-success">منتهية</span>',
        'cancelled' => '<span class="badge bg-danger">ملغية</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getResultBadge($result) {
    $badges = [
        'win' => '<span class="badge bg-success">فوز 🏆</span>',
        'loss' => '<span class="badge bg-danger">خسارة</span>',
        'draw' => '<span class="badge bg-secondary">تعادل</span>',
        'pending' => '<span class="badge bg-warning text-dark">قيد الانتظار</span>'
    ];
    return $badges[$result] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getHomeAwayBadge($homeAway) {
    return $homeAway === 'home' 
        ? '<span class="badge bg-success">أرض</span>' 
        : '<span class="badge bg-warning text-dark">خارج</span>';
}

function formatDate($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return $timestamp ? date('d M Y', $timestamp) : '-';
}

function formatTime($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return $timestamp ? date('H:i', $timestamp) : '-';
}

function timeAgo($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    if (!$time) return '-';
    $diff = time() - $time;
    
    if ($diff < 60) return 'الآن';
    if ($diff < 3600) return floor($diff / 60) . ' دقيقة';
    if ($diff < 86400) return floor($diff / 3600) . ' ساعة';
    if ($diff < 604800) return floor($diff / 86400) . ' يوم';
    return formatDate($datetime);
}

// Check for success message from redirect
if (isset($_GET['success']) || isset($_GET['updated'])) {
    $message = isset($_GET['success']) ? '✅ تم إضافة المباراة بنجاح' : '✅ تم تحديث نتيجة المباراة بنجاح';
    $messageType = 'success';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المباريات | FitArabia</title>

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

        .match-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .match-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .match-card .match-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; flex-wrap: wrap; gap: 8px; }
        .match-card .match-teams { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .match-card .match-teams .vs { color: #64748b; font-weight: 400; }
        .match-card .match-meta { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0; }
        .match-card .match-meta .meta-item { font-size: 0.8rem; color: #94a3b8; background: rgba(255,255,255,0.03); padding: 2px 12px; border-radius: 12px; }
        .match-card .match-meta .meta-item strong { color: #f1f5f9; }
        .match-card .match-score {
            font-size: 2rem;
            font-weight: 900;
            text-align: center;
            padding: 12px;
            background: rgba(255,255,255,0.03);
            border-radius: 12px;
            margin: 10px 0;
        }
        .match-card .match-score .score-team { color: #f1f5f9; }
        .match-card .match-score .score-opponent { color: #94a3b8; }
        .match-card .match-score .score-separator { color: #64748b; }
        .match-card .match-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 6px; }
        .match-card .match-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .match-card .match-footer .actions { display: flex; gap: 6px; }
        .match-card .match-footer .actions .btn-action {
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
        .match-card .match-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .match-card .match-footer .actions .btn-action.danger:hover {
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
            max-width: 600px;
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
        .modal-actions .btn-save {
            flex: 1;
            background: #2d8f47;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            color: white;
            font-family: 'Tajawal', sans-serif;
        }
        .modal-actions .btn-save:hover { background: #1f7a3a; }
        .modal-actions .btn-cancel {
            flex: 1;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: #94a3b8;
            font-family: 'Tajawal', sans-serif;
        }
        .modal-actions .btn-cancel:hover { background: rgba(255,255,255,0.1); }

        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state .emoji { font-size: 4rem; display: block; }
        .empty-state h4 { color: #e2e8f0; margin-top: 12px; }
        .empty-state p { color: #94a3b8; font-size: 0.9rem; }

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

        /* Loading spinner */
        .spinner-border {
            width: 3rem;
            height: 3rem;
        }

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
            .match-card .match-score { font-size: 1.5rem; }
            .modal-box .form-row { grid-template-columns: 1fr; }
            .stat-card .stat-number { font-size: 1.4rem; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
            .match-card { padding: 16px; }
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
        <a href="matches.php" class="nav-item active">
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
                <div class="icon">⚽</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>المباريات</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 مدرب</span>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة مباراة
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

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">📅</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalMatches ?></div>
                        <div class="stat-label">إجمالي المباريات</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $upcomingMatches ?></div>
                        <div class="stat-label">قادمة</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $completedMatches ?></div>
                        <div class="stat-label">منتهية</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number" style="color:#ffd54f;"><?= $totalMatches - $completedMatches - $cancelledMatches ?></div>
                        <div class="stat-label">قيد الانتظار</div>
                    </div>
                </div>
            </div>

            <!-- Matches Grid -->
            <?php if (empty($matches)): ?>
                <div class="empty-state">
                    <span class="emoji">⚽</span>
                    <h4>لا توجد مباريات</h4>
                    <p>قم بإضافة مباراة جديدة لبدء جدولة المباريات</p>
                    <button class="btn btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة مباراة جديدة</button>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($matches as $match): 
                        $isCompleted = $match['status'] === 'completed';
                        $isUpcoming = $match['status'] === 'upcoming';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="match-card">
                            <div class="match-header">
                                <div>
                                    <div class="match-teams">
                                        <?= htmlspecialchars($match['team_name'] ?? 'فريقي') ?>
                                        <span class="vs">🆚</span>
                                        <?= htmlspecialchars($match['opponent']) ?>
                                    </div>
                                    <div class="match-meta">
                                        <span class="meta-item"><?= getMatchTypeBadge($match['match_type']) ?></span>
                                        <span class="meta-item"><?= getMatchStatusBadge($match['status']) ?></span>
                                        <span class="meta-item"><?= getHomeAwayBadge($match['home_away']) ?></span>
                                        <?php if ($isCompleted): ?>
                                        <span class="meta-item"><?= getResultBadge($match['result']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="font-size: 1.8rem;">⚽</div>
                            </div>

                            <div class="match-score">
                                <span class="score-team"><?= (int)$match['team_score'] ?></span>
                                <span class="score-separator"> - </span>
                                <span class="score-opponent"><?= (int)$match['opponent_score'] ?></span>
                            </div>

                            <div class="match-meta">
                                <span class="meta-item">📅 <strong><?= formatDate($match['match_date']) ?></strong></span>
                                <span class="meta-item">⏰ <strong><?= formatTime($match['match_date']) ?></strong></span>
                                <?php if ($match['location']): ?>
                                <span class="meta-item">📍 <strong><?= htmlspecialchars($match['location']) ?></strong></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($match['notes']): ?>
                            <div style="font-size:0.8rem; color:#94a3b8; margin-top:6px;">
                                📝 <?= nl2br(htmlspecialchars(substr($match['notes'], 0, 60) . (strlen($match['notes']) > 60 ? '...' : ''))) ?>
                            </div>
                            <?php endif; ?>

                            <div class="match-footer">
                                <div class="info">
                                    <i class="far fa-calendar-alt"></i> <?= timeAgo($match['created_at']) ?>
                                </div>
                                <div class="actions">
                                    <button class="btn-action" title="عرض التفاصيل" onclick="viewMatch(<?= (int)$match['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($isUpcoming): ?>
                                    <button class="btn-action" title="تعديل النتيجة" onclick="openResultModal(<?= (int)$match['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button class="btn-action danger" title="حذف" onclick="deleteMatch(<?= (int)$match['id'] ?>, '<?= htmlspecialchars($match['opponent']) ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($matches) ?> مباراة
                </div>
            <?php endif; ?>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لإدارة المباريات
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📋 حدد مواعيد المباريات مسبقاً
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 سجل نتائج المباريات لمتابعة الأداء
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            🔄 قم بتحليل أداء الفريق بعد كل مباراة
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة مباراة ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-plus-circle"></i> إضافة مباراة</div>
            <form method="POST" action="">
                <input type="hidden" name="add_match" value="1">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الفريق <span class="text-danger">*</span></label>
                        <select name="team_id" class="form-select" required>
                            <option value="">اختر الفريق</option>
                            <?php foreach ($teams as $team): ?>
                            <option value="<?= (int)$team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الخصم <span class="text-danger">*</span></label>
                        <input type="text" name="opponent" class="form-control" placeholder="مثال: اتحاد بسكرة" required maxlength="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">نوع المباراة</label>
                        <select name="match_type" class="form-select">
                            <option value="friendly">ودية</option>
                            <option value="league">دوري</option>
                            <option value="cup">كأس</option>
                            <option value="tournament">بطولة</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملعب</label>
                        <select name="home_away" class="form-select">
                            <option value="home">أرض</option>
                            <option value="away">خارج</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="match_date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوقت <span class="text-danger">*</span></label>
                        <input type="time" name="match_time" class="form-control" value="18:00" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المدينة</label>
                        <input type="text" name="location" class="form-control" placeholder="مثال: عنابة" maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الملعب</label>
                        <input type="text" name="stadium" class="form-control" placeholder="مثال: ملعب 19 ماي 1956" maxlength="150">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">ملاحظات</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="أي ملاحظات إضافية..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: تحديث النتيجة ===== -->
    <div class="modal-overlay" id="resultModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تحديث النتيجة</div>
            <form method="POST" action="">
                <input type="hidden" name="update_result" value="1">
                <input type="hidden" name="match_id" id="result_match_id">

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">أهداف الفريق</label>
                        <input type="number" name="team_score" id="result_team_score" class="form-control" value="0" min="0" max="99">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">أهداف الخصم</label>
                        <input type="number" name="opponent_score" id="result_opponent_score" class="form-control" value="0" min="0" max="99">
                    </div>
                </div>

                <div class="alert alert-info" style="background:rgba(59,130,246,0.1); border-color:rgba(59,130,246,0.2); color:#93c5fd; border-radius:12px;">
                    <i class="fas fa-info-circle"></i> سيتم تحديد النتيجة تلقائياً بناءً على الأهداف
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ النتيجة</button>
                    <button type="button" class="btn-cancel" onclick="closeResultModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: عرض تفاصيل المباراة ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-info-circle"></i> تفاصيل المباراة</div>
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
        // ADD MODAL
        // ============================================================
        function openAddModal() {
            document.getElementById('addModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // RESULT MODAL
        // ============================================================
        function openResultModal(matchId) {
            document.getElementById('result_match_id').value = matchId;
            document.getElementById('resultModal').classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeResultModal() {
            document.getElementById('resultModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewMatch(matchId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('matches.php?get_match=1&id=' + matchId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const m = data.match;
                        const statusMap = {
                            'upcoming': 'قادمة',
                            'ongoing': 'جارية',
                            'completed': 'منتهية',
                            'cancelled': 'ملغية'
                        };
                        const resultMap = {
                            'win': '🏆 فوز',
                            'loss': 'خسارة',
                            'draw': 'تعادل',
                            'pending': 'قيد الانتظار'
                        };
                        const typeMap = {
                            'friendly': 'ودية',
                            'league': 'دوري',
                            'cup': 'كأس',
                            'tournament': 'بطولة'
                        };
                        const homeAwayMap = {
                            'home': 'أرض 🏠',
                            'away': 'خارج ✈️'
                        };
                        
                        const matchDate = new Date(m.match_date);
                        const dateStr = matchDate.toLocaleDateString('ar-EG');
                        const timeStr = matchDate.toLocaleTimeString('ar-EG', {hour:'2-digit', minute:'2-digit'});
                        const createdDate = new Date(m.created_at).toLocaleDateString('ar-EG');
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:3rem; background:rgba(45,143,71,0.1); width:80px; height:80px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    ⚽
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${m.team_name} 🆚 ${m.opponent}</h4>
                                <div style="display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-top:4px;">
                                    <span class="badge bg-primary">${typeMap[m.match_type]}</span>
                                    <span class="badge ${m.status === 'upcoming' ? 'bg-primary' : m.status === 'ongoing' ? 'bg-warning text-dark' : m.status === 'completed' ? 'bg-success' : 'bg-danger'}">${statusMap[m.status]}</span>
                                    <span class="badge ${m.home_away === 'home' ? 'bg-success' : 'bg-warning text-dark'}">${homeAwayMap[m.home_away]}</span>
                                    ${m.status === 'completed' ? `<span class="badge ${m.result === 'win' ? 'bg-success' : m.result === 'loss' ? 'bg-danger' : 'bg-secondary'}">${resultMap[m.result]}</span>` : ''}
                                </div>
                            </div>
                            <div style="font-size:2rem; font-weight:900; text-align:center; padding:16px; background:rgba(255,255,255,0.03); border-radius:12px; margin-bottom:12px;">
                                <span style="color:#f1f5f9;">${m.team_score}</span>
                                <span style="color:#64748b;"> - </span>
                                <span style="color:#94a3b8;">${m.opponent_score}</span>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.9rem;">
                                <div><span style="color:#94a3b8;">📅 التاريخ:</span> <strong style="color:#f1f5f9;">${dateStr}</strong></div>
                                <div><span style="color:#94a3b8;">⏰ الوقت:</span> <strong style="color:#f1f5f9;">${timeStr}</strong></div>
                                ${m.location ? `<div><span style="color:#94a3b8;">📍 المدينة:</span> <strong style="color:#f1f5f9;">${m.location}</strong></div>` : ''}
                                ${m.stadium ? `<div><span style="color:#94a3b8;">🏟️ الملعب:</span> <strong style="color:#f1f5f9;">${m.stadium}</strong></div>` : ''}
                                <div><span style="color:#94a3b8;">📅 تاريخ الإضافة:</span> <strong style="color:#f1f5f9;">${createdDate}</strong></div>
                            </div>
                            ${m.notes ? `<div style="margin-top:10px; padding:10px; background:rgba(255,255,255,0.03); border-radius:8px; color:#94a3b8; font-size:0.85rem;">📝 ${m.notes}</div>` : ''}
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على المباراة</p>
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
        // DELETE MATCH
        // ============================================================
        function deleteMatch(matchId, opponent) {
            if (confirm(`⚠️ هل أنت متأكد من حذف المباراة ضد "${opponent}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + matchId;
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

        console.log('⚽ FitArabia - Matches Management');
        console.log('📊 Total matches:', <?= $totalMatches ?>);
        console.log('⏳ Upcoming:', <?= $upcomingMatches ?>);
        console.log('✅ Completed:', <?= $completedMatches ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>