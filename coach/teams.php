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
    
} catch (PDOException $e) {}

// ============================================================
// جلب أو إنشاء بيانات المدرب
// ============================================================
$coachId = null;

try {
    $stmt = $pdo->prepare("SELECT id FROM coaches WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
    $coach = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($coach) {
        $coachId = $coach['id'];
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
        $coachId = $pdo->lastInsertId();
    }
} catch (PDOException $e) {
    $coachId = 1;
}

// ============================================================
// معالجة الإضافة والتعديل والحذف
// ============================================================
$message = '';
$messageType = '';

// === حذف فريق ===
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $teamId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT name FROM teams WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $teamId, 'coach_id' => $coachId]);
        $team = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($team) {
            $stmt = $pdo->prepare("DELETE FROM teams WHERE id = :id AND coach_id = :coach_id");
            $stmt->execute(['id' => $teamId, 'coach_id' => $coachId]);
            $message = '✅ تم حذف الفريق "' . htmlspecialchars($team['name']) . '" بنجاح';
            $messageType = 'success';
        } else {
            $message = '❌ الفريق غير موجود';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = '❌ حدث خطأ في حذف الفريق';
        $messageType = 'danger';
    }
}

// === إضافة فريق جديد ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_team'])) {
    $name = trim($_POST['name'] ?? '');
    $sportType = trim($_POST['sport_type'] ?? 'كرة القدم');
    $category = trim($_POST['category'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $wilaya = trim($_POST['wilaya'] ?? '');
    $club = trim($_POST['club'] ?? '');
    $foundedYear = !empty($_POST['founded_year']) ? (int)$_POST['founded_year'] : null;
    $isActive = isset($_POST['is_active']) ? 1 : 1;
    
    if (empty($name) || empty($sportType)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO teams (coach_id, name, sport_type, category, city, wilaya, club, founded_year, is_active)
                VALUES (:coach_id, :name, :sport_type, :category, :city, :wilaya, :club, :founded_year, :is_active)
            ");
            $stmt->execute([
                'coach_id' => $coachId,
                'name' => $name,
                'sport_type' => $sportType,
                'category' => $category,
                'city' => $city,
                'wilaya' => $wilaya,
                'club' => $club,
                'founded_year' => $foundedYear,
                'is_active' => $isActive
            ]);
            $message = '✅ تم إضافة الفريق "' . htmlspecialchars($name) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في إضافة الفريق: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// === تحديث فريق ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_team'])) {
    $teamId = (int)$_POST['team_id'];
    $name = trim($_POST['name'] ?? '');
    $sportType = trim($_POST['sport_type'] ?? 'كرة القدم');
    $category = trim($_POST['category'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $wilaya = trim($_POST['wilaya'] ?? '');
    $club = trim($_POST['club'] ?? '');
    $foundedYear = !empty($_POST['founded_year']) ? (int)$_POST['founded_year'] : null;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name) || empty($sportType)) {
        $message = '❌ الرجاء ملء جميع الحقول المطلوبة';
        $messageType = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE teams SET 
                    name = :name,
                    sport_type = :sport_type,
                    category = :category,
                    city = :city,
                    wilaya = :wilaya,
                    club = :club,
                    founded_year = :founded_year,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id AND coach_id = :coach_id
            ");
            $stmt->execute([
                'id' => $teamId,
                'coach_id' => $coachId,
                'name' => $name,
                'sport_type' => $sportType,
                'category' => $category,
                'city' => $city,
                'wilaya' => $wilaya,
                'club' => $club,
                'founded_year' => $foundedYear,
                'is_active' => $isActive
            ]);
            $message = '✅ تم تحديث الفريق "' . htmlspecialchars($name) . '" بنجاح';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = '❌ حدث خطأ في تحديث الفريق: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================================
// جلب بيانات الفرق
// ============================================================
$teams = [];
$totalTeams = 0;
$activeTeams = 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM teams WHERE coach_id = :coach_id ORDER BY name ASC");
    $stmt->execute(['coach_id' => $coachId]);
    $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalTeams = count($teams);
    $activeTeams = count(array_filter($teams, fn($t) => $t['is_active'] == 1));
    
} catch (PDOException $e) {
    $teams = [];
    $totalTeams = 0;
    $activeTeams = 0;
}

// ============================================================
// الحصول على فريق واحد للعرض (AJAX)
// ============================================================
if (isset($_GET['get_team']) && isset($_GET['id'])) {
    $teamId = (int)$_GET['id'];
    $singleTeam = null;
    try {
        $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = :id AND coach_id = :coach_id");
        $stmt->execute(['id' => $teamId, 'coach_id' => $coachId]);
        $singleTeam = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $singleTeam = null;
    }
    
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        if ($singleTeam) {
            echo json_encode(['success' => true, 'team' => $singleTeam]);
        } else {
            echo json_encode(['success' => false, 'message' => 'الفريق غير موجود']);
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
    <title>الفرق | FitArabia</title>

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

        .team-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.25s;
            height: 100%;
        }
        .team-card:hover { transform: translateY(-4px); border-color: #2d8f47; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }

        .team-card .team-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .team-card .team-name { font-weight: 700; font-size: 1.2rem; color: #f1f5f9; }
        .team-card .team-sport { font-size: 0.85rem; color: #81c784; }
        .team-card .team-details { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin: 12px 0; padding: 12px 0; border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .team-card .team-details .detail { font-size: 0.8rem; color: #94a3b8; }
        .team-card .team-details .detail strong { color: #f1f5f9; }
        .team-card .team-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 6px; }
        .team-card .team-footer .actions { display: flex; gap: 6px; }
        .team-card .team-footer .actions .btn-action {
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
        .team-card .team-footer .actions .btn-action:hover {
            background: rgba(45,143,71,0.15);
            color: #4ade80;
        }
        .team-card .team-footer .actions .btn-action.danger:hover {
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

        .status-badge { font-size: 0.7rem; padding: 3px 12px; border-radius: 20px; }
        .status-badge.active { background: rgba(76,175,80,0.2); color: #4caf50; }
        .status-badge.inactive { background: rgba(239,68,68,0.2); color: #ef4444; }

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
            .team-card .team-details { grid-template-columns: 1fr; }
            .modal-box .form-row { grid-template-columns: 1fr; }
            .stat-card .stat-number { font-size: 1.4rem; }
        }
        @media (max-width: 576px) {
            .header .actions .back-btn span { display: none; }
            .stat-card { padding: 14px; }
            .stat-card .stat-number { font-size: 1.2rem; }
            .modal-box { padding: 20px 16px; }
            .team-card { padding: 16px; }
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
        <a href="players.php" class="nav-item">
            <i class="fas fa-users"></i> اللاعبين
        </a>
        <a href="teams.php" class="nav-item active">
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
                <div class="icon">🏆</div>
                <div>
                    <h5>FitArabia</h5>
                    <small>إدارة الفرق</small>
                </div>
            </div>
            <div class="actions">
                <span class="role-badge">👨‍🏫 مدرب</span>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> إضافة فريق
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
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number" style="color:#60a5fa;"><?= $totalTeams ?></div>
                        <div class="stat-label">إجمالي الفرق</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number" style="color:#4caf50;"><?= $activeTeams ?></div>
                        <div class="stat-label">فرق نشطة</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-number" style="color:#f59e0b;"><?= $totalTeams - $activeTeams ?></div>
                        <div class="stat-label">فرق غير نشطة</div>
                    </div>
                </div>
            </div>

            <!-- Teams Grid -->
            <?php if (empty($teams)): ?>
                <div class="empty-state">
                    <span class="emoji">🏟️</span>
                    <h4>لا يوجد فرق</h4>
                    <p>قم بإضافة فريق جديد لبدء إدارة فرقك</p>
                    <button class="btn-outline-success mt-3" onclick="openAddModal()">➕ إضافة فريق جديد</button>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($teams as $team): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="team-card">
                            <div class="team-header">
                                <div>
                                    <div class="team-name">
                                        <?= htmlspecialchars($team['name']) ?>
                                        <span class="status-badge <?= $team['is_active'] ? 'active' : 'inactive' ?>">
                                            <?= $team['is_active'] ? 'نشط' : 'غير نشط' ?>
                                        </span>
                                    </div>
                                    <div class="team-sport">⚽ <?= htmlspecialchars($team['sport_type']) ?></div>
                                </div>
                                <div style="font-size: 2rem;">🏆</div>
                            </div>

                            <div class="team-details">
                                <?php if ($team['category']): ?>
                                <div class="detail">📋 الفئة: <strong><?= htmlspecialchars($team['category']) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($team['club']): ?>
                                <div class="detail">🏛️ النادي: <strong><?= htmlspecialchars($team['club']) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($team['city']): ?>
                                <div class="detail">📍 المدينة: <strong><?= htmlspecialchars($team['city']) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($team['wilaya']): ?>
                                <div class="detail">🗺️ الولاية: <strong><?= htmlspecialchars($team['wilaya']) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($team['founded_year']): ?>
                                <div class="detail">📅 تأسس: <strong><?= $team['founded_year'] ?></strong></div>
                                <?php endif; ?>
                            </div>

                            <div class="team-footer">
                                <div class="info" style="font-size:0.75rem;color:#94a3b8;">
                                    <i class="far fa-calendar-alt"></i> <?= date('d M Y', strtotime($team['created_at'])) ?>
                                </div>
                                <div class="actions">
                                    <button class="btn-action" title="عرض التفاصيل" onclick="viewTeam(<?= $team['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action" title="تعديل" onclick="openEditModal(<?= $team['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action danger" title="حذف" onclick="deleteTeam(<?= $team['id'] ?>, '<?= htmlspecialchars($team['name']) ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-4" style="color: #94a3b8; font-size: 0.85rem;">
                    عرض <?= count($teams) ?> فريق
                </div>
            <?php endif; ?>

            <!-- Tips -->
            <div class="stat-card mt-4" style="background:rgba(26,35,126,0.05); border-color:rgba(26,35,126,0.15);">
                <div style="font-weight: 700; color: #90caf9; margin-bottom: 8px;">
                    <i class="fas fa-lightbulb" style="color:#ffd54f;"></i> نصائح لإدارة الفرق
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📋 حدد أهداف واضحة لكل فريق
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            👥 قم بتوزيع اللاعبين حسب مراكزهم
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="font-size:0.85rem;color:#94a3b8;padding:4px 0;">
                            📊 تابع أداء الفرق بشكل دوري
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ===== MODAL: إضافة فريق ===== -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-plus-circle"></i> إضافة فريق جديد</div>
            <form method="POST" action="">
                <input type="hidden" name="add_team" value="1">

                <div class="mb-3">
                    <label class="form-label">اسم الفريق <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="مثال: شبيبة عنابة" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">نوع الرياضة <span class="text-danger">*</span></label>
                    <select name="sport_type" class="form-select" required>
                        <option value="كرة القدم">⚽ كرة القدم</option>
                        <option value="كرة السلة">🏀 كرة السلة</option>
                        <option value="كرة اليد">🤾 كرة اليد</option>
                        <option value="الكرة الطائرة">🏐 الكرة الطائرة</option>
                        <option value="السباحة">🏊 السباحة</option>
                        <option value="ألعاب القوى">🏃 ألعاب القوى</option>
                        <option value="الملاكمة">🥊 الملاكمة</option>
                        <option value="الجودو">🥋 الجودو</option>
                        <option value="أخرى">🏅 أخرى</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الفئة</label>
                        <input type="text" name="category" class="form-control" placeholder="مثال: شباب">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سنة التأسيس</label>
                        <input type="number" name="founded_year" class="form-control" placeholder="مثال: 2020" min="1900" max="2099">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المدينة</label>
                        <input type="text" name="city" class="form-control" placeholder="مثال: عنابة">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الولاية</label>
                        <input type="text" name="wilaya" class="form-control" placeholder="مثال: عنابة">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">النادي</label>
                    <input type="text" name="club" class="form-control" placeholder="مثال: شبيبة عنابة">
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

    <!-- ===== MODAL: تعديل فريق ===== -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-edit"></i> تعديل الفريق</div>
            <form method="POST" action="">
                <input type="hidden" name="edit_team" value="1">
                <input type="hidden" name="team_id" id="edit_team_id">

                <div class="mb-3">
                    <label class="form-label">اسم الفريق <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">نوع الرياضة <span class="text-danger">*</span></label>
                    <select name="sport_type" id="edit_sport_type" class="form-select" required>
                        <option value="كرة القدم">⚽ كرة القدم</option>
                        <option value="كرة السلة">🏀 كرة السلة</option>
                        <option value="كرة اليد">🤾 كرة اليد</option>
                        <option value="الكرة الطائرة">🏐 الكرة الطائرة</option>
                        <option value="السباحة">🏊 السباحة</option>
                        <option value="ألعاب القوى">🏃 ألعاب القوى</option>
                        <option value="الملاكمة">🥊 الملاكمة</option>
                        <option value="الجودو">🥋 الجودو</option>
                        <option value="أخرى">🏅 أخرى</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">الفئة</label>
                        <input type="text" name="category" id="edit_category" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سنة التأسيس</label>
                        <input type="number" name="founded_year" id="edit_founded_year" class="form-control" min="1900" max="2099">
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">المدينة</label>
                        <input type="text" name="city" id="edit_city" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الولاية</label>
                        <input type="text" name="wilaya" id="edit_wilaya" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">النادي</label>
                    <input type="text" name="club" id="edit_club" class="form-control">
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

    <!-- ===== MODAL: عرض تفاصيل الفريق ===== -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal-box">
            <div class="modal-handle"></div>
            <div class="modal-title"><i class="fas fa-info-circle"></i> تفاصيل الفريق</div>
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
        function openEditModal(teamId) {
            fetch('teams.php?get_team=1&id=' + teamId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const t = data.team;
                        document.getElementById('edit_team_id').value = t.id;
                        document.getElementById('edit_name').value = t.name || '';
                        document.getElementById('edit_sport_type').value = t.sport_type || 'كرة القدم';
                        document.getElementById('edit_category').value = t.category || '';
                        document.getElementById('edit_founded_year').value = t.founded_year || '';
                        document.getElementById('edit_city').value = t.city || '';
                        document.getElementById('edit_wilaya').value = t.wilaya || '';
                        document.getElementById('edit_club').value = t.club || '';
                        document.getElementById('edit_is_active').checked = t.is_active == 1;
                        
                        document.getElementById('editModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('خطأ في جلب بيانات الفريق');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ في جلب بيانات الفريق');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        // ============================================================
        // VIEW MODAL
        // ============================================================
        function viewTeam(teamId) {
            document.getElementById('viewModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            
            fetch('teams.php?get_team=1&id=' + teamId + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const t = data.team;
                        const status = t.is_active ? '✅ نشط' : '❌ غير نشط';
                        
                        document.getElementById('viewContent').innerHTML = `
                            <div style="text-align:center; margin-bottom: 16px;">
                                <div style="font-size:4rem; background:rgba(45,143,71,0.1); width:100px; height:100px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin:0 auto;">
                                    🏆
                                </div>
                                <h4 style="color:#f1f5f9; margin-top:8px;">${t.name}</h4>
                                <div style="color:#81c784;">${t.sport_type}</div>
                                <div style="margin-top:4px;">${status}</div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.9rem;">
                                ${t.category ? `<div><span style="color:#94a3b8;">📋 الفئة:</span> <strong style="color:#f1f5f9;">${t.category}</strong></div>` : ''}
                                ${t.club ? `<div><span style="color:#94a3b8;">🏛️ النادي:</span> <strong style="color:#f1f5f9;">${t.club}</strong></div>` : ''}
                                ${t.city ? `<div><span style="color:#94a3b8;">📍 المدينة:</span> <strong style="color:#f1f5f9;">${t.city}</strong></div>` : ''}
                                ${t.wilaya ? `<div><span style="color:#94a3b8;">🗺️ الولاية:</span> <strong style="color:#f1f5f9;">${t.wilaya}</strong></div>` : ''}
                                ${t.founded_year ? `<div><span style="color:#94a3b8;">📅 سنة التأسيس:</span> <strong style="color:#f1f5f9;">${t.founded_year}</strong></div>` : ''}
                                <div><span style="color:#94a3b8;">📅 تاريخ الإضافة:</span> <strong style="color:#f1f5f9;">${new Date(t.created_at).toLocaleDateString('ar-EG')}</strong></div>
                                <div><span style="color:#94a3b8;">🔄 آخر تحديث:</span> <strong style="color:#f1f5f9;">${new Date(t.updated_at).toLocaleDateString('ar-EG')}</strong></div>
                            </div>
                        `;
                    } else {
                        document.getElementById('viewContent').innerHTML = `
                            <div class="text-center py-4">
                                <span style="font-size:3rem;">😅</span>
                                <p style="color:#94a3b8;">لم يتم العثور على الفريق</p>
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
        // DELETE TEAM
        // ============================================================
        function deleteTeam(teamId, teamName) {
            if (confirm(`⚠️ هل أنت متأكد من حذف الفريق "${teamName}"؟\nهذا الإجراء لا يمكن التراجع عنه.`)) {
                window.location.href = '?delete=1&id=' + teamId;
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

        console.log('🏆 FitArabia - Teams Management');
        console.log('📊 Total teams:', <?= $totalTeams ?>);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>