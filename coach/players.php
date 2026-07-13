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
// ✅ إنشاء جدول coaches إذا لم يكن موجوداً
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
} catch (PDOException $e) {}

// ============================================================
// ✅ جلب أو إنشاء بيانات المدرب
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
        $stmt = $pdo->prepare("
            INSERT INTO coaches (user_id, first_name, last_name, specialization, club, city, wilaya, experience_years)
            VALUES (:user_id, :first_name, :last_name, 'كرة القدم', 'شبيبة عنابة', 'عنابة', 'عنابة', 5)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'first_name' => $userName,
            'last_name' => ''
        ]);
        $coachId = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("
            SELECT c.*, u.email, u.phone, u.full_name 
            FROM coaches c
            JOIN users u ON c.user_id = u.id
            WHERE c.id = :id
        ");
        $stmt->execute(['id' => $coachId]);
        $coach = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $coachId = $coach['id'];
    }
} catch (PDOException $e) {
    $coachId = 1;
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
// ✅ إنشاء جدول players إذا لم يكن موجوداً
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS players (
            id INT PRIMARY KEY AUTO_INCREMENT,
            coach_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            full_name VARCHAR(100),
            jersey_number INT,
            `position` VARCHAR(50),
            position_en VARCHAR(20),
            birth_date DATE,
            height DECIMAL(5,2),
            weight DECIMAL(5,2),
            phone VARCHAR(20),
            email VARCHAR(100),
            goals_scored INT DEFAULT 0,
            assists INT DEFAULT 0,
            matches_played INT DEFAULT 0,
            attendance_rate INT DEFAULT 0,
            fitness_level INT DEFAULT 70,
            status ENUM('active', 'injured', 'suspended', 'inactive') DEFAULT 'active',
            join_date DATE,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
            INDEX idx_coach_id (coach_id),
            INDEX idx_status (status),
            INDEX idx_position (position_en)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (PDOException $e) {}

// ============================================================
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// === حذف لاعب ===
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $playerId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT full_name FROM players WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $playerId, 'coach_id' => $coachId]);
        $player = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($player) {
            $stmt = $pdo->prepare("DELETE FROM players WHERE id = :id AND coach_id = :coach_id");
            $stmt->execute(['id' => $playerId, 'coach_id' => $coachId]);
            $message = '✅ تم حذف اللاعب "' . htmlspecialchars($player['full_name']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ اللاعب غير موجود';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف اللاعب';
        $messageType = 'danger';
    }
}

// === إضافة لاعب جديد ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_player'])) {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $fullName = trim($_POST['full_name'] ?? $firstName . ' ' . $lastName);
    $jerseyNumber = !empty($_POST['jersey_number']) ? (int)$_POST['jersey_number'] : null;
    $position = trim($_POST['position'] ?? '');
    $positionEn = trim($_POST['position_en'] ?? 'forward');
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    if (empty($firstName) || empty($lastName) || empty($position)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO players (
                    coach_id, first_name, last_name, full_name, jersey_number, 
                    `position`, position_en, birth_date, height, weight, 
                    phone, email, status, join_date, created_at
                ) VALUES (
                    :coach_id, :first_name, :last_name, :full_name, :jersey_number,
                    :position, :position_en, :birth_date, :height, :weight,
                    :phone, :email, :status, CURDATE(), NOW()
                )
            ");
            $result = $stmt->execute([
                'coach_id' => $coachId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'full_name' => $fullName,
                'jersey_number' => $jerseyNumber,
                'position' => $position,
                'position_en' => $positionEn,
                'birth_date' => $birthDate,
                'height' => $height,
                'weight' => $weight,
                'phone' => $phone,
                'email' => $email,
                'status' => $status
            ]);
            
            if ($result) {
                $message = '✅ تم إضافة اللاعب "' . htmlspecialchars($fullName) . '" بنجاح';
                $messageType = 'success';
            } else {
                $message = '❌ فشل في إضافة اللاعب';
                $messageType = 'danger';
            }
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة اللاعب: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث لاعب ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_player'])) {
    $playerId = (int)$_POST['player_id'];
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $fullName = trim($_POST['full_name'] ?? $firstName . ' ' . $lastName);
    $jerseyNumber = !empty($_POST['jersey_number']) ? (int)$_POST['jersey_number'] : null;
    $position = trim($_POST['position'] ?? '');
    $positionEn = trim($_POST['position_en'] ?? 'forward');
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $goalsScored = (int)($_POST['goals_scored'] ?? 0);
    $assists = (int)($_POST['assists'] ?? 0);
    $matchesPlayed = (int)($_POST['matches_played'] ?? 0);
    $attendanceRate = (int)($_POST['attendance_rate'] ?? 0);
    $fitnessLevel = (int)($_POST['fitness_level'] ?? 70);
    
    if (empty($firstName) || empty($lastName) || empty($position)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE players SET 
                    first_name = :first_name,
                    last_name = :last_name,
                    full_name = :full_name,
                    jersey_number = :jersey_number,
                    `position` = :position,
                    position_en = :position_en,
                    birth_date = :birth_date,
                    height = :height,
                    weight = :weight,
                    phone = :phone,
                    email = :email,
                    status = :status,
                    goals_scored = :goals_scored,
                    assists = :assists,
                    matches_played = :matches_played,
                    attendance_rate = :attendance_rate,
                    fitness_level = :fitness_level,
                    updated_at = NOW()
                WHERE id = :id AND coach_id = :coach_id
            ");
            $result = $stmt->execute([
                'id' => $playerId,
                'coach_id' => $coachId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'full_name' => $fullName,
                'jersey_number' => $jerseyNumber,
                'position' => $position,
                'position_en' => $positionEn,
                'birth_date' => $birthDate,
                'height' => $height,
                'weight' => $weight,
                'phone' => $phone,
                'email' => $email,
                'status' => $status,
                'goals_scored' => $goalsScored,
                'assists' => $assists,
                'matches_played' => $matchesPlayed,
                'attendance_rate' => $attendanceRate,
                'fitness_level' => $fitnessLevel
            ]);
            
            if ($result) {
                $message = '✅ تم تحديث بيانات اللاعب "' . htmlspecialchars($fullName) . '" بنجاح';
                $messageType = 'success';
            } else {
                $message = '❌ فشل في تحديث اللاعب';
                $messageType = 'danger';
            }
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث اللاعب: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات اللاعبين من قاعدة البيانات
// ============================================================
$players = [];
$totalPlayers = 0;
$activePlayers = 0;
$injuredPlayers = 0;
$totalGoals = 0;
$totalAssists = 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM players WHERE coach_id = :coach_id ORDER BY goals_scored DESC, matches_played DESC");
    $stmt->execute(['coach_id' => $coachId]);
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalPlayers = count($players);
    $activePlayers = count(array_filter($players, fn($p) => $p['status'] === 'active'));
    $injuredPlayers = count(array_filter($players, fn($p) => $p['status'] === 'injured'));
    $totalGoals = array_sum(array_column($players, 'goals_scored'));
    $totalAssists = array_sum(array_column($players, 'assists'));
    
} catch (PDOException $e) {
    $players = [];
    $totalPlayers = 0;
    $activePlayers = 0;
    $injuredPlayers = 0;
    $totalGoals = 0;
    $totalAssists = 0;
}

// ============================================================
// معالجة الفلاتر
// ============================================================
$positionFilter = $_GET['position'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$searchFilter = $_GET['search'] ?? '';

$filteredPlayers = array_filter($players, function($player) use ($positionFilter, $statusFilter, $searchFilter) {
    if ($positionFilter !== 'all' && ($player['position_en'] ?? '') !== $positionFilter) {
        return false;
    }
    if ($statusFilter !== 'all' && ($player['status'] ?? '') !== $statusFilter) {
        return false;
    }
    if (!empty($searchFilter)) {
        $search = strtolower($searchFilter);
        $name = strtolower(($player['full_name'] ?? '') . ' ' . ($player['first_name'] ?? '') . ' ' . ($player['last_name'] ?? ''));
        if (strpos($name, $search) === false) {
            return false;
        }
    }
    return true;
});

usort($filteredPlayers, function($a, $b) {
    return ($b['goals_scored'] ?? 0) - ($a['goals_scored'] ?? 0);
});

// ============================================================
// دوال مساعدة
// ============================================================
function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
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

function getStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">نشط</span>',
        'injured' => '<span class="badge bg-danger">مصاب</span>',
        'suspended' => '<span class="badge bg-warning text-dark">موقوف</span>',
        'inactive' => '<span class="badge bg-secondary">غير نشط</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">غير محدد</span>';
}

function getPositionIcon($position) {
    $icons = [
        'goalkeeper' => '🧤',
        'defender' => '🛡️',
        'midfielder' => '⚡',
        'forward' => '⚽'
    ];
    return $icons[$position] ?? '🏃';
}

// ============================================================
// الحصول على لاعب واحد للعرض (AJAX)
// ============================================================
if (isset($_GET['get_player']) && isset($_GET['id'])) {
    $playerId = (int)$_GET['id'];
    $singlePlayer = null;
    try {
        $stmt = $pdo->prepare("SELECT * FROM players WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $playerId, 'coach_id' => $coachId]);
        $singlePlayer = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singlePlayer = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singlePlayer) {
            echo json_encode(['success' => true, 'player' => $singlePlayer]);
        } else {
            echo json_encode(['success' => false, 'message' => 'اللاعب غير موجود']);
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اللاعبين | FitArabia</title>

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

        .filter-bar {
            background: #1e293b;
            border-radius: 16px;
            padding: 16px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        .filter-bar .filter-group { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-bar .filter-btn {
            padding: 6px 16px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            background: transparent;
            color: #94a3b8;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
        }
        .filter-bar .filter-btn:hover { background: rgba(255,255,255,0.05); }
        .filter-bar .filter-btn.active { background: #2d8f47; border-color: #2d8f47; color: #ffffff; }
        .filter-bar .filter-btn.active-danger { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .filter-bar .search-box { flex: 1; min-width: 180px; position: relative; }
        .filter-bar .search-box input {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 8px 16px 8px 40px;
            color: #f1f5f9;
            font-size: 0.9rem;
            font-family: 'Tajawal', sans-serif;
        }
        .filter-bar .search-box input::placeholder { color: #64748b; }
        .filter-bar .search-box input:focus { outline: none; border-color: #2d8f47; }
        .filter-bar .search-box .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .player-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .player-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }
        .player-card .player-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .player-card .player-name { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .player-card .player-number { font-size: 0.8rem; color: #94a3b8; background: rgba(255,255,255,0.05); padding: 2px 10px; border-radius: 12px; }
        .player-card .player-position { display: flex; align-items: center; gap: 6px; font-size: 0.85rem; color: #81c784; margin-bottom: 8px; }
        .player-card .player-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin: 10px 0;
            padding: 10px 0;
            border-top: 1px solid rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .player-card .player-stats .stat { text-align: center; }
        .player-card .player-stats .stat .value { font-weight: 700; font-size: 1.1rem; color: #f1f5f9; }
        .player-card .player-stats .stat .label { font-size: 0.6rem; color: #94a3b8; }
        .player-card .player-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            flex-wrap: wrap;
            gap: 6px;
        }
        .player-card .player-footer .info { font-size: 0.75rem; color: #94a3b8; }
        .player-card .player-footer .actions { display: flex; gap: 6px; }
        .player-card .player-footer .actions .btn-action {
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
        .player-card .player-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .player-card .player-footer .actions .btn-action.danger:hover {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
        }
        .fitness-bar { width: 100%; height: 4px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow: hidden; margin-top: 8px; }
        .fitness-bar .fitness-fill { height: 100%; border-radius: 4px; transition: width 0.6s ease; }
        .fitness-bar .fitness-fill.high { background: #4caf50; }
        .fitness-bar .fitness-fill.medium { background: #ff9800; }
        .fitness-bar .fitness-fill.low { background: #ef4444; }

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
            max-width: 550px;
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
            .filter-bar { flex-direction: column; align-items: stretch; }
            .filter-bar .filter-group { justify-content: center; }
            .filter-bar .search-box { min-width: 100%; }
            .player-card .player-stats { grid-template-columns: repeat(3, 1fr); }
            .player-card .player-footer { flex-direction: column; align-items: stretch; }
            .stat-card .stat-number { font-size: 1.4rem; }
            .modal-box .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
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

        <!-- ✅ قائمة الأزرار - عنصر واحد فقط active -->
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i> نظرة عامة
        </a>
        <a href="players.php" class="nav-item active">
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
        <header class="header">
            <div class="brand">
                <div class="icon">👥</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>إدارة اللاعبين</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 مدرب</span>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة لاعب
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
                        <div class="stat-icon">👥</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalPlayers ?></div>
                        <div class="stat-label">إجمالي اللاعبين</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $activePlayers ?></div>
                        <div class="stat-label">نشط</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">⚠️</div>
                        <div class="stat-number" style="color:#ef4444;"><?= $injuredPlayers ?></div>
                        <div class="stat-label">مصاب</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon">⚽</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $totalGoals ?></div>
                        <div class="stat-label">إجمالي الأهداف</div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="filter-bar">
                <div class="filter-group">
                    <a href="?position=all&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $positionFilter === 'all' ? 'active' : '' ?>">الكل</a>
                    <a href="?position=goalkeeper&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $positionFilter === 'goalkeeper' ? 'active' : '' ?>">🧤 حراس</a>
                    <a href="?position=defender&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $positionFilter === 'defender' ? 'active' : '' ?>">🛡️ مدافعين</a>
                    <a href="?position=midfielder&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $positionFilter === 'midfielder' ? 'active' : '' ?>">⚡ وسط</a>
                    <a href="?position=forward&status=<?= $statusFilter ?>&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $positionFilter === 'forward' ? 'active' : '' ?>">⚽ مهاجمين</a>
                </div>
                
                <div class="filter-group">
                    <a href="?position=<?= $positionFilter ?>&status=all&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'all' ? 'active' : '' ?>">الكل</a>
                    <a href="?position=<?= $positionFilter ?>&status=active&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'active' ? 'active' : '' ?>" style="color:#4caf50;">نشط</a>
                    <a href="?position=<?= $positionFilter ?>&status=injured&search=<?= urlencode($searchFilter) ?>" 
                       class="filter-btn <?= $statusFilter === 'injured' ? 'active-danger' : '' ?>" style="color:#ef4444;">مصاب</a>
                </div>

                <div class="search-box">
                    <span class="search-icon"><i class="fas fa-search"></i></span>
                    <form method="GET" action="">
                        <input type="hidden" name="position" value="<?= $positionFilter ?>">
                        <input type="hidden" name="status" value="<?= $statusFilter ?>">
                        <input type="text" name="search" placeholder="🔍 بحث عن لاعب..." 
                               value="<?= htmlspecialchars($searchFilter) ?>"
                               onchange="this.form.submit()">
                    </form>
                </div>
            </div>

            <!-- Players -->
            <?php if (empty($filteredPlayers)): ?>
                <div class="empty-state">
                    <span class="emoji">📭</span>
                    <h4>لا يوجد لاعبين</h4>
                    <p>لم يتم العثور على لاعبين مطابقين للبحث</p>
                    <button class="btn btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة لاعب جديد</button>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($filteredPlayers as $player): 
                        $age = calculateAge($player['birth_date'] ?? null);
                        $fitnessLevel = $player['fitness_level'] ?? 70;
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="player-card">
                            <div class="player-header">
                                <div>
                                    <div class="player-name">
                                        <?= htmlspecialchars($player['full_name'] ?? $player['first_name'] . ' ' . $player['last_name']) ?>
                                    </div>
                                    <div class="player-position">
                                        <?= getPositionIcon($player['position_en'] ?? '') ?>
                                        <?= htmlspecialchars($player['position'] ?? 'لاعب') ?>
                                        <?= getStatusBadge($player['status'] ?? 'active') ?>
                                    </div>
                                </div>
                                <div class="player-number">#<?= $player['jersey_number'] ?? '?' ?></div>
                            </div>

                            <div class="player-stats">
                                <div class="stat">
                                    <div class="value" style="color:#f59e0b;">⚽ <?= $player['goals_scored'] ?? 0 ?></div>
                                    <div class="label">أهداف</div>
                                </div>
                                <div class="stat">
                                    <div class="value" style="color:#60a5fa;">🎯 <?= $player['assists'] ?? 0 ?></div>
                                    <div class="label">تمريرات</div>
                                </div>
                                <div class="stat">
                                    <div class="value" style="color:#4caf50;">📊 <?= $fitnessLevel ?>%</div>
                                    <div class="label">لياقة</div>
                                </div>
                            </div>

                            <div class="fitness-bar">
                                <div class="fitness-fill <?= $fitnessLevel >= 75 ? 'high' : ($fitnessLevel >= 50 ? 'medium' : 'low') ?>" 
                                     style="width: <?= $fitnessLevel ?>%;"></div>
                            </div>

                            <div class="player-footer">
                                <div class="info">
                                    <i class="far fa-calendar-alt"></i> <?= formatDate($player['join_date'] ?? '') ?>
                                    <?php if ($age): ?>
                                    <span style="margin: 0 6px;">•</span>
                                    <i class="fas fa-user"></i> <?= $age ?> سنة
                                    <?php endif; ?>
                                </div>
                                <div class="actions">
                                    <button class="btn-action" title="عرض التفاصيل" onclick="viewPlayer(<?= $player['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action" title="تعديل" onclick="openEditModal(<?= $player['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action danger" title="حذف" onclick="deletePlayer(<?= $player['id'] ?>, '<?= htmlspecialchars($player['full_name'] ?? $player['first_name']) ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($filteredPlayers) ?> لاعب من أصل <?= $totalPlayers ?>
                </div>
            <?php endif; ?>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لإدارة اللاعبين
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 تابع مستويات اللياقة لكل لاعب بشكل دوري
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            ⚽ سجل أهداف وتمريرات اللاعبين لمتابعة الأداء
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            💬 حافظ على التواصل المستمر مع اللاعبين
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة لاعب ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-user-plus"></i> إضافة لاعب جديد</div>
            <form method="POST" action="">
                <input type="hidden" name="add_player" value="1">
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control" placeholder="محمد" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control" placeholder="العتيبي" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" name="full_name" class="form-control" placeholder="محمد العتيبي">
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم القميص</label>
                        <input type="number" name="jersey_number" class="form-control" placeholder="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المركز <span class="text-danger">*</span></label>
                        <select name="position" class="form-select" required>
                            <option value="">اختر المركز</option>
                            <option value="حارس مرمى">🧤 حارس مرمى</option>
                            <option value="مدافع">🛡️ مدافع</option>
                            <option value="وسط ميدان">⚡ وسط ميدان</option>
                            <option value="مهاجم">⚽ مهاجم</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" class="form-select">
                            <option value="active">نشط</option>
                            <option value="injured">مصاب</option>
                            <option value="suspended">موقوف</option>
                            <option value="inactive">غير نشط</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الطول (سم)</label>
                        <input type="number" name="height" class="form-control" placeholder="178" step="0.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوزن (كجم)</label>
                        <input type="number" name="weight" class="form-control" placeholder="72" step="0.1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-control" placeholder="0555123456">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" placeholder="player@example.com">
                    </div>
                </div>
                <input type="hidden" name="position_en" value="forward">
                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ</button>
                    <button type="button" class="btn-cancel" onclick="closeAddModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: تعديل لاعب ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل بيانات اللاعب</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_player" value="1">
                <input type="hidden" name="player_id" id="edit_player_id">
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الاسم الأول <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم العائلة <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" name="full_name" id="edit_full_name" class="form-control">
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم القميص</label>
                        <input type="number" name="jersey_number" id="edit_jersey_number" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المركز <span class="text-danger">*</span></label>
                        <select name="position" id="edit_position" class="form-select" required>
                            <option value="حارس مرمى">🧤 حارس مرمى</option>
                            <option value="مدافع">🛡️ مدافع</option>
                            <option value="وسط ميدان">⚡ وسط ميدان</option>
                            <option value="مهاجم">⚽ مهاجم</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" id="edit_birth_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">نشط</option>
                            <option value="injured">مصاب</option>
                            <option value="suspended">موقوف</option>
                            <option value="inactive">غير نشط</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الطول (سم)</label>
                        <input type="number" name="height" id="edit_height" class="form-control" step="0.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوزن (كجم)</label>
                        <input type="number" name="weight" id="edit_weight" class="form-control" step="0.1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                </div>
                <hr style="border-color: rgba(255,255,255,0.05);">
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">⚽ الأهداف</label>
                        <input type="number" name="goals_scored" id="edit_goals" class="form-control" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">🎯 التمريرات</label>
                        <input type="number" name="assists" id="edit_assists" class="form-control" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">📊 المباريات</label>
                        <input type="number" name="matches_played" id="edit_matches" class="form-control" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">📈 الحضور %</label>
                        <input type="number" name="attendance_rate" id="edit_attendance" class="form-control" value="70" min="0" max="100">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">💪 مستوى اللياقة %</label>
                    <input type="number" name="fitness_level" id="edit_fitness" class="form-control" value="70" min="0" max="100">
                </div>
                <input type="hidden" name="position_en" id="edit_position_en">
                <div class="modal-actions">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> حفظ التغييرات</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL: عرض تفاصيل اللاعب ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-user"></i> تفاصيل اللاعب</div>
            <div id="viewContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>
            <button class="btn btn-outline-secondary w-100 mt-3" onclick="closeViewModal()" style="border-radius:12px; padding:12px; font-family:'Tajawal', sans-serif;">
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
        // EDIT MODAL
        // ============================================================
        function openEditModal(playerId) {
            fetch('players.php?get_player=1&id=' + playerId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.player;
                        document.getElementById('edit_player_id').value = p.id;
                        document.getElementById('edit_first_name').value = p.first_name || '';
                        document.getElementById('edit_last_name').value = p.last_name || '';
                        document.getElementById('edit_full_name').value = p.full_name || '';
                        document.getElementById('edit_jersey_number').value = p.jersey_number || '';
                        document.getElementById('edit_position').value = p.position || 'مهاجم';
                        document.getElementById('edit_birth_date').value = p.birth_date || '';
                        document.getElementById('edit_status').value = p.status || 'active';
                        document.getElementById('edit_height').value = p.height || '';
                        document.getElementById('edit_weight').value = p.weight || '';
                        document.getElementById('edit_phone').value = p.phone || '';
                        document.getElementById('edit_email').value = p.email || '';
                        document.getElementById('edit_goals').value = p.goals_scored || 0;
                        document.getElementById('edit_assists').value = p.assists || 0;
                        document.getElementById('edit_matches').value = p.matches_played || 0;
                        document.getElementById('edit_attendance').value = p.attendance_rate || 70;
                        document.getElementById('edit_fitness').value = p.fitness_level || 70;
                        document.getElementById('edit_position_en').value = p.position_en || 'forward';
                        
                        document.getElementById('editModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات اللاعب');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات اللاعب');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewPlayer(playerId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('players.php?get_player=1&id=' + playerId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.player;
                        const age = p.birth_date ? calculateAge(p.birth_date) : '-';
                        const statusBadge = getStatusBadge(p.status);
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:3rem; background:rgba(45,143,71,0.1); width:80px; height:80px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    👤
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${p.full_name || p.first_name + ' ' + p.last_name}</h4>
                                <div>${statusBadge}</div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:0.9rem;">
                                <div><span style="color:#94a3b8;">رقم القميص:</span> <strong style="color:#f1f5f9;">#${p.jersey_number || '-'}</strong></div>
                                <div><span style="color:#94a3b8;">المركز:</span> <strong style="color:#f1f5f9;">${p.position || '-'}</strong></div>
                                <div><span style="color:#94a3b8;">العمر:</span> <strong style="color:#f1f5f9;">${age} سنة</strong></div>
                                <div><span style="color:#94a3b8;">تاريخ الانضمام:</span> <strong style="color:#f1f5f9;">${formatDate(p.join_date)}</strong></div>
                                <div><span style="color:#94a3b8;">الطول:</span> <strong style="color:#f1f5f9;">${p.height || '-'} سم</strong></div>
                                <div><span style="color:#94a3b8;">الوزن:</span> <strong style="color:#f1f5f9;">${p.weight || '-'} كجم</strong></div>
                                <div><span style="color:#94a3b8;">⚽ الأهداف:</span> <strong style="color:#f59e0b;">${p.goals_scored || 0}</strong></div>
                                <div><span style="color:#94a3b8;">🎯 التمريرات:</span> <strong style="color:#60a5fa;">${p.assists || 0}</strong></div>
                                <div><span style="color:#94a3b8;">📊 المباريات:</span> <strong style="color:#f1f5f9;">${p.matches_played || 0}</strong></div>
                                <div><span style="color:#94a3b8;">📈 الحضور:</span> <strong style="color:#4caf50;">${p.attendance_rate || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">💪 اللياقة:</span> <strong style="color:#4caf50;">${p.fitness_level || 0}%</strong></div>
                                <div><span style="color:#94a3b8;">📞 الهاتف:</span> <strong style="color:#f1f5f9;">${p.phone || '-'}</strong></div>
                            </div>
                            ${p.email ? `<div style="margin-top:8px; color:#94a3b8;">📧 ${p.email}</div>` : ''}
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على اللاعب</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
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
        // DELETE PLAYER
        // ============================================================
        function deletePlayer(playerId, playerName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف اللاعب "${playerName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + playerId;
            }
        }

        // ============================================================
        // HELPER FUNCTIONS
        // ============================================================
        function calculateAge(birthDate) {
            if (!birthDate) return '-';
            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const m = today.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            return age;
        }

        function formatDate(date) {
            if (!date) return '-';
            const d = new Date(date);
            return d.toLocaleDateString('ar-EG', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function getStatusBadge(status) {
            const badges = {
                'active': '<span class="badge bg-success">نشط</span>',
                'injured': '<span class="badge bg-danger">مصاب</span>',
                'suspended': '<span class="badge bg-warning text-dark">موقوف</span>',
                'inactive': '<span class="badge bg-secondary">غير نشط</span>'
            };
            return badges[status] || '<span class="badge bg-secondary">غير محدد</span>';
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

        console.log('👥 FitArabia - Players Management');
        console.log('📊 Total players:', <?= $totalPlayers ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>