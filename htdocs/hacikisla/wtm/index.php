<?php
include('../database.php');
date_default_timezone_set('Europe/Istanbul');
session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}
// Konfigürasyon dosyasını dahil et
require_once('config.php');
$currentPage = basename($_SERVER['PHP_SELF']);
if (isset($_SESSION["username"])) {
    $username = $_SESSION["username"];
} else {
    header("Location: login.php");
    exit;
}
$config = require '../config.php';
$sql = "SELECT * FROM admin_settings WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $nickname = $row["username"];
    $create_ip = $row["create_ipadress"];
    $last_ip = $row["last_ipadress"];
    $email = $row["email"];
    $name = $row["name"];
    $surname = $row["surname"];
    $admin_role = $row["admin_role"];
    // Make sure theme is properly retrieved from database
    $theme = isset($row["theme"]) ? $row["theme"] : "light";
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $email = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light"; // Default theme
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["update_profile"])) {
        $new_name = $_POST["name"];
        $new_surname = $_POST["surname"];
        $new_email = $_POST["email"];
        $stmt = $conn->prepare("UPDATE admin_settings SET name = ?, surname = ?, email = ? WHERE username = ?");
        $stmt->bind_param("ssss", $new_name, $new_surname, $new_email, $username);
        if ($stmt->execute()) {
            $success_message = "Profil bilgileriniz başarıyla güncellendi.";
        } else {
            $error_message = "Profil bilgileri güncellenirken bir hata oluştu.";
        }
        $stmt->close();
    } elseif (isset($_POST["change_password"])) {
        $current_password = $_POST["current_password"];
        $new_password = $_POST["new_password"];
        $confirm_password = $_POST["confirm_password"];
        if (password_verify($current_password, $row["password"])) {
            if ($new_password == $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin_settings SET password = ? WHERE username = ?");
                $stmt->bind_param("ss", $hashed_password, $username);
                if ($stmt->execute()) {
                    $success_message = "Şifreniz başarıyla güncellendi.";
                } else {
                    $error_message = "Şifre güncellenirken bir hata oluştu.";
                }
                $stmt->close();
            } else {
                $error_message = "Yeni şifreler eşleşmiyor.";
            }
        } else {
            $error_message = "Mevcut şifre yanlış.";
        }
    } elseif (isset($_POST["add_admin"])) {
        $new_username = $_POST["new_username"];
        $new_password = $_POST["new_password"];
        $new_email = $_POST["new_email"];
        $new_name = $_POST["new_name"];
        $new_surname = $_POST["new_surname"];
        $new_role = $_POST["new_role"];
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin_settings (username, password, email, name, surname, admin_role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $new_username, $hashed_password, $new_email, $new_name, $new_surname, $new_role);
        if ($stmt->execute()) {
            $success_message = "Yeni admin başarıyla eklendi.";
        } else {
            $error_message = "Yeni admin eklenirken bir hata oluştu.";
        }
        $stmt->close();
    } elseif (isset($_POST["transfer_ownership"])) {
        $new_owner = $_POST["new_owner"];
        $stmt = $conn->prepare("UPDATE admin_settings SET admin_role = 'staff' WHERE admin_role = 'system_admin'");
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE admin_settings SET admin_role = 'system_admin' WHERE username = ?");
        $stmt->bind_param("s", $new_owner);
        if ($stmt->execute()) {
            $success_message = "Site sahipliği başarıyla aktarıldı.";
        } else {
            $error_message = "Site sahipliği aktarılırken bir hata oluştu.";
        }
        $stmt->close();
    }
}
$admin_list_sql = "SELECT * FROM admin_settings";
$admin_list_result = $conn->query($admin_list_sql);

// Site bilgilerini çek
$site_query = "SELECT * FROM site LIMIT 1";
$site_result = $conn->query($site_query);
$site = $site_result->fetch_assoc();
$basePath = $config['base_path'] ?? '';

$ipAddress = $_SERVER['REMOTE_ADDR'];
$loginTime = date("d.m.Y H:i:s");

// --- Notifications System (Backend) ---
if (isset($_GET['action'])) {
    // Ensure table exists
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255),
        message TEXT,
        type VARCHAR(50) DEFAULT 'info',
        priority VARCHAR(50) DEFAULT 'normal',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if ($_GET['action'] == 'get_notifications') {
        header('Content-Type: application/json');
        $result = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 20");
        $data = [];
        if ($result) {
            $data = $result->fetch_all(MYSQLI_ASSOC);
        }
        echo json_encode($data);
        exit;
    }
    if ($_GET['action'] == 'mark_read' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $id");
        exit;
    }
    if ($_GET['action'] == 'mark_all_read') {
        $conn->query("UPDATE notifications SET is_read = 1");
        exit;
    }
    if ($_GET['action'] == 'add_notification' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $title = $_POST['title'];
        $message = $_POST['message'];
        $type = $_POST['type'];
        $priority = $_POST['priority'];
        $stmt = $conn->prepare("INSERT INTO notifications (title, message, type, priority) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $message, $type, $priority);
        $stmt->execute();
        exit;
    }
}

// --- Real Data Fetching ---

// Helper functions for safe stats
function getSafeCount($conn, $table) {
    try {
        $check = $conn->query("SHOW TABLES LIKE '$table'");
        if ($check && $check->num_rows > 0) {
            $res = $conn->query("SELECT COUNT(*) FROM `$table`");
            if ($res) return $res->fetch_row()[0];
        }
    } catch (Exception $e) {}
    return 0;
}

function getSafeSum($conn, $table, $col) {
    try {
        $check = $conn->query("SHOW TABLES LIKE '$table'");
        if ($check && $check->num_rows > 0) {
            $res = $conn->query("SELECT SUM($col) FROM `$table`");
            if ($res) return $res->fetch_row()[0];
        }
    } catch (Exception $e) {}
    return 0;
}

// 1. Stats
$total_members = getSafeCount($conn, 'members');
$total_projects = getSafeCount($conn, 'projects');
$total_donations = getSafeSum($conn, 'donations', 'amount');
$total_visits = getSafeCount($conn, 'security_logs');

// 2. Cron Status
$cron_status = 'Bilinmiyor';
$cron_class = 'secondary';
$cron_file = '../cache/cron_system_log.json';
if (file_exists($cron_file)) {
    $cron_data = json_decode(file_get_contents($cron_file), true);
    if (isset($cron_data['timestamp'])) {
        $last_run = strtotime($cron_data['timestamp']); // Assuming UTC from log
        $diff = time() - $last_run; // server time vs log time
        // Better: use DateTime comparison if timezone issues persist, but simplistic diff works if server time is consistent
        if ($diff < 3600) {
            $cron_status = 'Çalışıyor';
            $cron_class = 'success';
        } else {
            $cron_status = 'Gecikmeli';
            $cron_class = 'warning';
        }
    }
}

// 3. Recent Activities
$activities = [];
$sql_activity = "
    (SELECT 'member' as type, created_at, CONCAT('Yeni üye: ', name) as title, 'members.php' as link FROM members)
    UNION
    (SELECT 'donation' as type, created_at, CONCAT('Yeni bağış: ₺', amount) as title, 'bagislar.php' as link FROM donations)
    UNION
    (SELECT 'project' as type, created_at, CONCAT('Yeni proje: ', title) as title, 'projeler.php' as link FROM projects)
    UNION
    (SELECT 'security' as type, created_at, CONCAT('Sistem: ', action) as title, 'admin_settings.php' as link FROM security_logs WHERE action != 'Login')
    ORDER BY created_at DESC LIMIT 3
";
$result_activity = $conn->query($sql_activity);
if ($result_activity) {
    while($row = $result_activity->fetch_assoc()) {
        $activities[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği - Yönetim Paneli</title>
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath . ($site['favicon'] ?? '/icon.ico'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath . ($site['favicon'] ?? '/icon.ico'); ?>" type="image/x-icon">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            /* Dark Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --danger-color: #e63946;
            --dark-color: #e9ecef;
            --gray-dark: #ced4da;
            --gray-medium: #adb5bd;
            --gray-light: #212529;
            --text-color: #f8f9fa;
            --body-bg: #121212;
            --card-bg: #1e1e1e;
            <?php else: ?>
            /* Light Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --danger-color: #e63946;
            --dark-color: #1f2937;
            --gray-dark: #374151;
            --gray-medium: #6b7280;
            --gray-light: #f3f4f6;
            --text-color: #111827;
            --body-bg: #f9fafb;
            --card-bg: #ffffff;
            <?php endif; ?>
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 70px;
            --topbar-height: 70px;
            --transition-speed: 0.3s;
            --border-radius: 12px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        * {margin: 0; padding: 0; box-sizing: border-box;}
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: var(--body-bg);
            color: var(--text-color);
            overflow-x: hidden;
        }
        ::-webkit-scrollbar {width: 6px; height: 6px;}
        ::-webkit-scrollbar-track {background: var(--gray-light); border-radius: 3px;}
        ::-webkit-scrollbar-thumb {background: var(--accent-color); border-radius: 3px; transition: all 0.3s ease;}
        ::-webkit-scrollbar-thumb:hover {background: var(--primary-color);}
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--card-bg);
            color: var(--text-color);
            overflow-y: auto;
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            box-shadow: 1px 0 10px rgba(0,0,0,0.05);
        }
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar-header {
            padding: 20px;
            text-align: center;
        }
        .sidebar-header img {
            max-width: 120px;
            margin-bottom: 10px;
            transition: all var(--transition-speed) ease;
        }
        .nav-menu {padding: 15px 0;}
        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            border-radius: 8px;
            margin: 5px 10px;
            color: var(--gray-medium);
        }
        .nav-item:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .nav-item.active {
            background: var(--primary-color);
            color: white;
        }
        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        .topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topbar-height);
            background: var(--card-bg);
            display: flex;
            align-items: center;
            padding: 0 25px;
            z-index: 999;
            transition: all var(--transition-speed) ease;
            box-shadow: 0 1px 10px rgba(0,0,0,0.05);
        }
        .topbar.sidebar-collapsed {left: var(--sidebar-collapsed-width);}
        .toggle-sidebar {
            font-size: 1.2rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all var(--transition-speed) ease;
            color: var(--gray-medium);
        }
        .toggle-sidebar:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .user-info {
            margin-left: auto;
            position: relative;
        }
        .user-info-content {
            display: flex;
            align-items: center;
            padding: 8px 15px;
            border-radius: 50px;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        .user-info-content:hover {background: var(--gray-light);}
        .user-info img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }
        .user-info .user-details {display: flex; flex-direction: column;}
        .user-info .user-name {font-weight: 600; font-size: 0.9rem;}
        .user-info .user-role {font-size: 0.8rem; color: var(--gray-medium);}
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1001;
            margin-top: 10px;
            overflow: hidden;
        }
        .user-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .user-dropdown-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: var(--gray-dark);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .user-dropdown-item:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .user-dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding: calc(var(--topbar-height) + 20px) 25px 25px;
            transition: all var(--transition-speed) ease;
            min-height: 100vh;
        }
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: none;
            margin-bottom: 25px;
            overflow: hidden;
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 20px;
            font-weight: 600;
        }
        .card-body {padding: 20px;}
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            transition: all var(--transition-speed) ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stat-card .icon {
            font-size: 2rem;
            margin-bottom: 15px;
            display: inline-block;
            padding: 15px;
            border-radius: 12px;
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
        }
        .stat-card:nth-child(2) .icon {
            background: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
        }
        .stat-card:nth-child(3) .icon {
            background: rgba(247, 37, 133, 0.1);
            color: var(--warning-color);
        }
        .stat-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        .stat-card p {
            color: var(--gray-medium);
            margin: 0;
            font-weight: 500;
        }
        .quick-actions {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 25px;
        }
        .quick-actions h5 {
            margin-bottom: 20px;
            font-weight: 600;
            color: var(--dark-color);
        }
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .action-btn {
            padding: 15px;
            border: none;
            border-radius: var(--border-radius);
            color: white;
            cursor: pointer;
            transition: all var(--transition-speed);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }
        .action-btn i {margin-right: 10px;}
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .alert {
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            border: none;
        }
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }
        .content-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
        }
        .content-card h5 {
            margin-bottom: 20px;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .activity-list {margin-top: 15px;}
        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .activity-item:last-child {border-bottom: none;}
        .status-list {margin-top: 15px;}
        .status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .status-item:last-child {border-bottom: none;}
        .nav-menu a {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .badge-success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
        }
        .badge-warning {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--warning-color);
        }
        .badge-danger {
            background-color: rgba(230, 57, 70, 0.1);
            color: var(--danger-color);
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            padding: 20px 0;
            color: var(--gray-medium);
            font-size: 0.9rem;
        }
        .top-menu {display: flex; margin-left: 30px;}
        .menu-item {position: relative; margin-right: 10px;}
        .menu-link {
            color: var(--gray-dark);
            text-decoration: none;
            padding: 8px 15px;
            display: flex;
            align-items: center;
            border-radius: 6px;
            transition: all var(--transition-speed) ease;
            font-weight: 500;
        }
        .menu-link:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .menu-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            margin-top: 10px;
            overflow: hidden;
        }
        .menu-item:hover .menu-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .dropdown-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: var(--gray-dark);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .dropdown-item:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .dropdown-divider {
            height: 1px;
            background: var(--gray-light);
            margin: 5px 0;
        }
        .notifications {position: relative; margin-right: 15px;}
        .notifications-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gray-light);
            color: var(--gray-dark);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        .notifications-icon:hover {
            background: var(--primary-color);
            color: white;
        }
        .notifications-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--warning-color);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .search-bar {position: relative; margin-left: 20px;}
        .search-bar input {
            padding: 10px 15px 10px 40px;
            border: none;
            background: var(--gray-light);
            border-radius: 50px;
            width: 300px;
            font-size: 0.9rem;
            transition: all var(--transition-speed) ease;
            color: var(--text-color);
        }
        .search-bar input:focus {
            outline: none;
            box-shadow: 0 0 0 2px var(--primary-color);
        }
        .search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-medium);
        }
        @media (max-width: 1200px) {
            .search-bar {display: none;}
        }
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar.collapsed {width: 80px;}
        .sidebar.collapsed .nav-item {text-align: center; padding: 0.75rem 0;}
        .sidebar.collapsed .nav-item i {margin-right: 0;}
        .main-content.sidebar-collapsed {margin-left: 80px !important;}
        .topbar.sidebar-collapsed {left: 80px !important;}
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
            .top-menu {display: none;}
        }
        @media (max-width: 768px) {
            .dashboard-stats {grid-template-columns: 1fr;}
            .content-grid {grid-template-columns: 1fr;}
        }
        /* Theme toggle button */
        .theme-toggle {
            margin-right: 15px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--gray-light);
            color: var(--gray-dark);
            transition: all var(--transition-speed) ease;
        }
        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
        }
        
        /* Notification Dropdown Styles */
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 350px;
            max-width: 400px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1001;
            margin-top: 10px;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.1);
        }
        
        .notification-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .notification-header {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--gray-light);
        }
        
        .notification-header h6 {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .notification-body {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            position: relative;
        }
        
        .notification-item:hover {
            background: var(--gray-light);
        }
        
        .notification-item.unread {
            background: rgba(67, 97, 238, 0.05);
            border-left: 3px solid var(--primary-color);
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-title {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .notification-message {
            color: var(--gray-medium);
            font-size: 0.9rem;
            margin-bottom: 8px;
            line-height: 1.4;
        }
        
        .notification-time {
            font-size: 0.8rem;
            color: var(--gray-medium);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .notification-type-info { color: var(--accent-color); }
        .notification-type-success { color: var(--success-color); }
        .notification-type-warning { color: var(--warning-color); }
        .notification-type-error { color: var(--danger-color); }
        
        .notification-badge {
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
        }
        
        .priority-low { background: rgba(108, 117, 125, 0.1); color: var(--gray-medium); }
        .priority-normal { background: rgba(67, 97, 238, 0.1); color: var(--primary-color); }
        .priority-high { background: rgba(247, 37, 133, 0.1); color: var(--warning-color); }
        .priority-urgent { background: rgba(230, 57, 70, 0.1); color: var(--danger-color); }
        
        .notification-footer {
            padding: 10px 20px;
            border-top: 1px solid rgba(0,0,0,0.1);
            background: var(--gray-light);
            text-align: center;
        }
        
        .notification-footer button {
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 0.9rem;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all var(--transition-speed) ease;
        }
        
        .notification-footer button:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .notification-badge-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--warning-color);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .add-notification-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        
        .add-notification-btn:hover {
            background: var(--secondary-color);
        }
        /* Additional Dark Mode Fixes */
        <?php if($theme === "dark"): ?>
        .activity-item strong { color: #f8f9fa !important; }
        .text-muted { color: #adb5bd !important; }
        <?php endif; ?>
    </style>
</head>
<body>
  <body class="<?php echo $theme === 'dark' ? 'dark-theme' : 'light-theme'; ?>">

<!-- Sidebar -->
<div class="sidebar <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'collapsed' : ''; ?>">
    <div class="sidebar-header">
        <img src="<?php echo htmlspecialchars($sidebarConfig['logo']); ?>" alt="Logo">
        <h5><?php echo htmlspecialchars($sidebarConfig['title']); ?></h5>
    </div>
    <div class="nav-menu">
        <?php foreach ($sidebarConfig['items'] as $item): ?>
            <a href="<?php echo htmlspecialchars($item['url']); ?>" class="nav-item <?php echo ($currentPage == basename($item['url'])) ? 'active' : ''; ?>">
                <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>
                <span><?php echo htmlspecialchars($item['text']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
    <!-- Top Bar -->
    <div class="topbar <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
        <div class="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </div>
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Ara...">
        </div>
        <!-- Top Menu -->
        <div class="top-menu">
            <div class="menu-item">
                <a href="#" class="menu-link">Anasayfa</a>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    İşlemler <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-plus-circle"></i> Yeni Üye Ekle
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-edit"></i> İçerik Düzenle
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-tasks"></i> Görev Yönetimi
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-cog"></i> Sistem Ayarları
                    </a>
                </div>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    Raporlar <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-chart-line"></i> Üye İstatistikleri
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-hand-holding-usd"></i> Bağış Raporları
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-calendar-check"></i> Etkinlik Raporları
                    </a>
                </div>
            </div>
        </div>
        <div class="notifications">
            <div class="notifications-icon" id="notificationToggle">
                <i class="fas fa-bell"></i>
            </div>
            <div class="notification-badge-count" id="notificationBadge">3</div>
            
            <!-- Notification Dropdown -->
            <div class="notification-dropdown" id="notificationDropdown">
                <div class="notification-header">
                    <h6><i class="fas fa-bell me-2"></i>Bildirimler</h6>
                    <button class="add-notification-btn" data-bs-toggle="modal" data-bs-target="#addNotificationModal">
                        <i class="fas fa-plus me-1"></i>Ekle
                    </button>
                </div>
                <div class="notification-body" id="notificationsList">
                    <!-- Notifications will be loaded here -->
                </div>
                <div class="notification-footer">
                    <button id="markAllRead" style="display: none;">
                        <i class="fas fa-check-double me-1"></i>Tümünü Okundu İşaretle
                    </button>
                </div>
            </div>
        </div>
        <div class="user-info">
            <div class="user-info-content">
                <img src="https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png" alt="Admin">
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($name); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars(getRoleName($admin_role)); ?></span>
                </div>
                <i class="fas fa-chevron-down ms-2"></i>
            </div>
            <div class="user-dropdown">
                <a href="admin_settings.php" class="user-dropdown-item">
                    <i class="fas fa-user"></i> Profil
                </a>
                <a href="admin_settings.php" class="user-dropdown-item">
                    <i class="fas fa-cog"></i> Ayarlar
                </a>
                <a href="#" class="user-dropdown-item">
                    <i class="fas fa-bell"></i> Bildirimler
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="user-dropdown-item text-danger">
                    <i class="fas fa-sign-out-alt"></i> Çıkış Yap
                </a>
            </div>
        </div>
    </div>
    
    <!-- Add Notification Modal -->
    <div class="modal fade" id="addNotificationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: var(--card-bg); color: var(--text-color);">
                <div class="modal-header" style="border-bottom: 1px solid rgba(0,0,0,0.1);">
                    <h5 class="modal-title"><i class="fas fa-bell me-2"></i>Yeni Bildirim Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="notificationForm">
                        <div class="mb-3">
                            <label for="notificationTitle" class="form-label">Başlık</label>
                            <input type="text" class="form-control" id="notificationTitle" required
                                   style="background: var(--gray-light); border: 1px solid rgba(0,0,0,0.1); color: var(--text-color);">
                        </div>
                        <div class="mb-3">
                            <label for="notificationMessage" class="form-label">Mesaj</label>
                            <textarea class="form-control" id="notificationMessage" rows="3" required
                                      style="background: var(--gray-light); border: 1px solid rgba(0,0,0,0.1); color: var(--text-color);"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="notificationType" class="form-label">Tür</label>
                                <select class="form-select" id="notificationType"
                                        style="background: var(--gray-light); border: 1px solid rgba(0,0,0,0.1); color: var(--text-color);">
                                    <option value="info">Bilgi</option>
                                    <option value="success">Başarı</option>
                                    <option value="warning">Uyarı</option>
                                    <option value="error">Hata</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="notificationPriority" class="form-label">Öncelik</label>
                                <select class="form-select" id="notificationPriority"
                                        style="background: var(--gray-light); border: 1px solid rgba(0,0,0,0.1); color: var(--text-color);">
                                    <option value="low">Düşük</option>
                                    <option value="normal" selected>Normal</option>
                                    <option value="high">Yüksek</option>
                                    <option value="urgent">Acil</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.1);">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" form="notificationForm" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Bildirim Ekle
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
        <!-- Hoş Geldin Mesajı -->
        <div class="alert alert-primary alert-dismissible fade show d-flex align-items-center" id="welcomeAlert" style="display: none;">
            <i class="fas fa-user-circle me-3 fs-4"></i>
            <div>
                <span class="fw-bold">Merhaba, <?php echo htmlspecialchars($name); ?>!</span>
                <span class="d-block text-muted mt-1">Son giriş: <?php echo htmlspecialchars($loginTime); ?></span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <!-- Stats Cards -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <i class="fas fa-users mb-2 text-primary"></i>
                <h3><?php echo number_format($total_members); ?></h3>
                <p>Toplam Üye</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-project-diagram mb-2 text-success"></i>
                <h3><?php echo $total_projects; ?></h3>
                <p>Aktif Proje</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-hand-holding-heart mb-2 text-danger"></i>
                <h3>₺<?php echo number_format($total_donations, 2, ',', '.'); ?></h3>
                <p>Toplam Bağış</p>
            </div>
        </div>
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h5>Hızlı İşlemler</h5>
            <div class="action-buttons">
                <a href="icerik-yonetimi.php?action=add" class="action-btn text-decoration-none" style="background: var(--success-color);">
                    <i class="fas fa-plus"></i> Yeni Haber Ekle
                </a>
                <a href="icerik-yonetimi.php" class="action-btn text-decoration-none" style="background: var(--accent-color);">
                    <i class="fas fa-edit"></i> İçerik Düzenle
                </a>
                <a href="general_settings.php" class="action-btn text-decoration-none" style="background: var(--warning-color);">
                    <i class="fas fa-cog"></i> Ayarlar
                </a>
                <a href="general_settings.php#announcement" class="action-btn text-decoration-none" style="background: var(--danger-color);">
                    <i class="fas fa-bell"></i> Duyuru Yayınla
                </a>
            </div>
        </div>
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Activities -->
            <div class="content-card">
                <h5>Son Aktiviteler</h5>
                <div class="activity-list">
                    <?php if (empty($activities)): ?>
                        <p class="text-muted text-center py-3">Henüz aktivite yok.</p>
                    <?php else: ?>
                        <?php foreach($activities as $act):
                            $icon = 'circle'; $color = 'secondary';
                            switch($act['type']) {
                                case 'member': $icon = 'user-plus'; $color = 'success'; break;
                                case 'donation': $icon = 'hand-holding-heart'; $color = 'danger'; break;
                                case 'project': $icon = 'project-diagram'; $color = 'primary'; break;
                                case 'security': $icon = 'shield-alt'; $color = 'warning'; break;
                            }
                            $timeAgo = round((time() - strtotime($act['created_at'])) / 60);
                            $timeText = $timeAgo < 60 ? "$timeAgo dakika önce" : round($timeAgo/60) . " saat önce";
                            if ($timeAgo < 1) $timeText = "Az önce";
                        ?>
                        <div class="activity-item d-flex align-items-center py-2">
                            <div class="me-3 text-center" style="width: 30px;">
                                <i class="fas fa-<?php echo $icon; ?> text-<?php echo $color; ?>"></i>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($act['title']); ?></strong>
                                <small class="text-muted d-block"><?php echo $timeText; ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <!-- System Status -->
            <div class="content-card">
                <h5>Sistem Durumu</h5>
                <div class="status-list">
                    <div class="status-item d-flex justify-content-between align-items-center py-2">
                        <span>Sunucu Durumu</span>
                        <span class="badge bg-success">Güncel</span>
                    </div>
                    <div class="status-item d-flex justify-content-between align-items-center py-2">
                        <span>Cron Görevleri</span>
                        <span class="badge bg-<?php echo $cron_class; ?>"><?php echo $cron_status; ?></span>
                    </div>
                    <div class="status-item d-flex justify-content-between align-items-center py-2">
                        <span>TDYS Sürümü:</span>
                        <span class="badge bg-info"><?php echo htmlspecialchars($config['version'] ?? '1.0.0'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const topbar = document.querySelector('.topbar');
        const toggleBtn = document.querySelector('.toggle-sidebar');
        
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    // Mobile
                    if (sidebar) sidebar.classList.toggle('active');
                } else {
                    // Desktop
                    if (sidebar) sidebar.classList.toggle('collapsed');
                    if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                    if (topbar) topbar.classList.toggle('sidebar-collapsed');
                    
                    // Save state
                    if (sidebar) {
                        const isCollapsed = sidebar.classList.contains('collapsed');
                        document.cookie = `sidebar_collapsed=${isCollapsed}; path=/; max-age=31536000`;
                    }
                }
            });
        }
        
        // User Dropdown Toggle
        const userInfo = document.querySelector('.user-info');
        const userDropdown = document.querySelector('.user-dropdown');
        if (userInfo && userDropdown) {
            userInfo.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.classList.toggle('show');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function() {
                userDropdown.classList.remove('show');
            });
        }

        // Welcome Alert Logic
        const welcomeAlert = document.getElementById('welcomeAlert');
        if (welcomeAlert) {
            // Check if shown in this session
            if (!sessionStorage.getItem('welcomeShown')) {
                welcomeAlert.style.display = 'flex'; // Show it
                sessionStorage.setItem('welcomeShown', 'true');
                
                // Auto close after 5 seconds
                setTimeout(() => {
                    const alert = bootstrap.Alert.getInstance(welcomeAlert);
                    if (alert) alert.close();
                    else new bootstrap.Alert(welcomeAlert).close();
                }, 5000);
            } else {
                welcomeAlert.remove(); // Remove from DOM if already shown
            }
        }
        
        // Navigation Active State
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                navItems.forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });
        
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                // Get current theme
                const currentTheme = '<?php echo $theme; ?>';
                // Set new theme
                const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                
                // Send AJAX request to update theme preference
                fetch('update_theme.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'theme=' + newTheme
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        // Reload page to apply new theme
                        window.location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error updating theme:', error);
                });
            });
        }
    </script>

    <script>
        // Notifications System
        let notifications = [];
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
            
            // Notification toggle
            document.getElementById('notificationToggle').addEventListener('click', function(e) {
                e.stopPropagation();
                const dropdown = document.getElementById('notificationDropdown');
                dropdown.classList.toggle('show');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                const dropdown = document.getElementById('notificationDropdown');
                const toggle = document.getElementById('notificationToggle');
                if (!dropdown.contains(e.target) && !toggle.contains(e.target)) {
                    dropdown.classList.remove('show');
                }
            });
            
            // Notification form submit
            document.getElementById('notificationForm').addEventListener('submit', function(e) {
                e.preventDefault();
                addNotification();
            });
            
            // Mark all read button
            document.getElementById('markAllRead').addEventListener('click', function() {
                markAllNotificationsRead();
            });
        });
        
        function loadNotifications() {
            fetch('index.php?action=get_notifications')
                .then(response => response.json())
                .then(data => {
                    notifications = data.map(n => ({
                        id: n.id,
                        title: n.title,
                        message: n.message,
                        type: n.type,
                        priority: n.priority,
                        time: new Date(n.created_at), // Convert DB timestamp
                        read: n.is_read == 1
                    }));
                    updateNotificationDisplay();
                });
        }
        
        function updateNotificationDisplay() {
            const notificationsList = document.getElementById('notificationsList');
            const notificationBadge = document.getElementById('notificationBadge');
            const markAllReadBtn = document.getElementById('markAllRead');
            
            // Count unread notifications
            const unreadCount = notifications.filter(n => !n.read).length;
            
            // Update badge
            if (unreadCount > 0) {
                notificationBadge.textContent = unreadCount;
                notificationBadge.style.display = 'flex';
                markAllReadBtn.style.display = 'block';
            } else {
                notificationBadge.style.display = 'none';
                markAllReadBtn.style.display = 'none';
            }
            
            // Update notifications list
            if (notifications.length === 0) {
                notificationsList.innerHTML = `
                    <div class="notification-item text-center py-4">
                        <i class="fas fa-bell-slash text-muted mb-2 d-block" style="font-size: 2rem;"></i>
                        <div class="text-muted">Henüz bildirim yok</div>
                    </div>
                `;
            } else {
                notificationsList.innerHTML = notifications.map(notification => `
                    <div class="notification-item ${!notification.read ? 'unread' : ''}" onclick="markNotificationRead(${notification.id})">
                        <div class="notification-title">
                            <i class="fas fa-${getNotificationIcon(notification.type)} notification-type-${notification.type} me-2"></i>
                            ${notification.title}
                            ${!notification.read ? '<span class="badge bg-primary ms-2">Yeni</span>' : ''}
                        </div>
                        <div class="notification-message">${notification.message}</div>
                        <div class="notification-time">
                            <span><i class="fas fa-clock me-1"></i>${formatTime(notification.time)}</span>
                            <span class="badge notification-badge priority-${notification.priority}">${getPriorityText(notification.priority)}</span>
                        </div>
                    </div>
                `).join('');
            }
        }
        
        function addNotification() {
            const title = document.getElementById('notificationTitle').value;
            const message = document.getElementById('notificationMessage').value;
            const type = document.getElementById('notificationType').value;
            const priority = document.getElementById('notificationPriority').value;
            
            if (!title || !message) {
                alert('Lütfen başlık ve mesaj alanlarını doldurun.');
                return;
            }
            
            const formData = new FormData();
            formData.append('title', title);
            formData.append('message', message);
            formData.append('type', type);
            formData.append('priority', priority);

            fetch('index.php?action=add_notification', {
                method: 'POST',
                body: formData
            }).then(() => {
                loadNotifications(); // Reload list
                document.getElementById('notificationForm').reset();
                const modal = bootstrap.Modal.getInstance(document.getElementById('addNotificationModal'));
                modal.hide();
                showToast('Bildirim başarıyla eklendi!', 'success');
            });
        }
        
        function markNotificationRead(id) {
            const notification = notifications.find(n => n.id === id);
            if (notification && !notification.read) {
                fetch('index.php?action=mark_read', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + id
                }).then(() => {
                    notification.read = true;
                    updateNotificationDisplay();
                });
            }
        }
        
        function markAllNotificationsRead() {
            fetch('index.php?action=mark_all_read').then(() => {
                notifications.forEach(n => n.read = true);
                updateNotificationDisplay();
                showToast('Tüm bildirimler okundu olarak işaretlendi.', 'success');
            });
        }
        
        function getNotificationIcon(type) {
            const icons = {
                'info': 'info-circle',
                'success': 'check-circle',
                'warning': 'exclamation-triangle',
                'error': 'exclamation-circle'
            };
            return icons[type] || 'bell';
        }
        
        function getPriorityText(priority) {
            const priorities = {
                'low': 'Düşük',
                'normal': 'Normal',
                'high': 'Yüksek',
                'urgent': 'Acil'
            };
            return priorities[priority] || 'Normal';
        }
        
        function formatTime(date) {
            const now = new Date();
            const diff = now - date;
            const minutes = Math.floor(diff / (1000 * 60));
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            
            if (minutes < 1) return 'Şimdi';
            if (minutes < 60) return `${minutes} dakika önce`;
            if (hours < 24) return `${hours} saat önce`;
            if (days < 7) return `${days} gün önce`;
            
            return date.toLocaleDateString('tr-TR');
        }
        
        function showToast(message, type = 'info') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            toast.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.remove();
                }
            }, 3000);
        }
    </script>
</body>
</html>