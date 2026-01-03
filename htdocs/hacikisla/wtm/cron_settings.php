<?php
session_start();
date_default_timezone_set('Europe/Istanbul');
require_once 'config.php';
require_once '../database.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Kullanıcı bilgilerini al
$username = $_SESSION["username"];
$currentPage = basename($_SERVER['PHP_SELF']);
$sql = "SELECT * FROM admin_settings WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $name = $row["name"];
    $surname = $row["surname"];
    $admin_role = $row["admin_role"];
    $theme = isset($row["theme"]) ? $row["theme"] : "light";
    $profile_image = isset($row["profile_image"]) ? $row["profile_image"] : "";
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light";
    $profile_image = "";
}

// Create cron_jobs table if not exists (for internal scheduled tasks)
$create_cron_table = "
CREATE TABLE IF NOT EXISTS cron_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    command TEXT NOT NULL,
    schedule VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_run TIMESTAMP NULL,
    next_run TIMESTAMP NULL,
    run_count INT DEFAULT 0,
    success_count INT DEFAULT 0,
    error_count INT DEFAULT 0,
    last_output TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_cron_table);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_type = $_POST['form_type'] ?? '';
    
    if ($form_type === 'add_cron') {
        $name_job = $_POST['name'] ?? '';
        $command = $_POST['command'] ?? '';
        $schedule = $_POST['schedule'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'active';
        
        if ($name_job && $command && $schedule) {
            $next_run = calculateNextRun($schedule);
            $stmt = $conn->prepare("INSERT INTO cron_jobs (name, command, schedule, description, status, next_run) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name_job, $command, $schedule, $description, $status, $next_run);
            if ($stmt->execute()) {
                $success_message = "Cron görevi başarıyla eklendi.";
            } else {
                $error_message = "Hata: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    
    if ($form_type === 'update_status') {
        $cron_id = $_POST['cron_id'] ?? 0;
        $new_status = $_POST['new_status'] ?? '';
        if ($cron_id && $new_status) {
            $stmt = $conn->prepare("UPDATE cron_jobs SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $cron_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    if ($form_type === 'delete_cron') {
        $cron_id = $_POST['cron_id'] ?? 0;
        if ($cron_id) {
            $stmt = $conn->prepare("DELETE FROM cron_jobs WHERE id = ?");
            $stmt->bind_param("i", $cron_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    if ($form_type === 'clear_logs') {
        $conn->query("TRUNCATE TABLE cron_logs");
        $success_message = "Tüm cron logları temizlendi.";
    }
}

// Function to calculate next run time
function calculateNextRun($schedule) {
    $now = new DateTime();
    switch ($schedule) {
        case '* * * * *': $now->add(new DateInterval('PT1M')); break;
        case '0 * * * *': $now->add(new DateInterval('PT1H')); break;
        case '0 0 * * *': $now->add(new DateInterval('P1D')); break;
        case '0 0 * * 0': $now->add(new DateInterval('P7D')); break;
        case '0 0 1 * *': $now->add(new DateInterval('P1M')); break;
        default: $now->add(new DateInterval('PT1H')); 
    }
    return $now->format('Y-m-d H:i:s');
}

// Helper: Convert UTC log time to Istanbul time
function formatToIstanbul($dateStr) {
    if (!$dateStr) return '-';
    try {
        $date = new DateTime($dateStr, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('Europe/Istanbul'));
        return $date->format('d.m.Y H:i:s');
    } catch (Exception $e) {
        return $dateStr;
    }
}

// AJAX Status Endpoint
if (isset($_GET['action']) && $_GET['action'] == 'get_status') {
    header('Content-Type: application/json');
    
    // Get System Cron Info from logs
    $last_cron_run_time = null;
    $system_log_data = null;
    $json_file = '.database.local';
    $detailed_log_file = '../cache/cron_system_log.json';

    if (file_exists($detailed_log_file)) {
        $system_log_data = json_decode(file_get_contents($detailed_log_file), true);
        if (isset($system_log_data['timestamp'])) {
            $last_cron_run_time = $system_log_data['timestamp'];
        }
    } elseif (file_exists($json_file)) {
        $data = json_decode(file_get_contents($json_file), true);
        if (isset($data['last_run'])) {
            $last_cron_run_time = $data['last_run'];
        }
    }
    
    $system_health = 'unknown';
    $health_message = 'Veri yok';
    
    if ($last_cron_run_time) {
        $now_utc = new DateTime('now', new DateTimeZone('UTC'));
        $last_run_date = new DateTime($last_cron_run_time, new DateTimeZone('UTC'));
        $diff = $now_utc->getTimestamp() - $last_run_date->getTimestamp();

        if ($diff < 3600) {
            $system_health = 'good';
            $health_message = 'Sistem sağlıklı çalışıyor.';
        } elseif ($diff < 86400) {
            $system_health = 'warning';
            $health_message = 'Son 24 saatte çalışmış ancak gecikme olabilir.';
        } else {
            $system_health = 'error';
            $health_message = 'Cron uzun süredir çalışmıyor!';
        }
    }

    echo json_encode([
        'last_run_formatted' => $last_cron_run_time ? formatToIstanbul($last_cron_run_time) : 'Hiç çalışmadı',
        'health' => $system_health,
        'health_message' => $health_message,
        'has_log' => $system_log_data ? true : false,
        'health_text' => ($system_health == 'good' ? 'Sağlıklı' : ($system_health == 'warning' ? 'Uyarı' : 'Hata'))
    ]);
    exit;
}

// Get cron jobs
$result = $conn->query("SELECT * FROM cron_jobs ORDER BY created_at DESC");
$cron_jobs = $result->fetch_all(MYSQLI_ASSOC);

// Get System Cron Info from logs
$last_cron_run_time = null;
$system_log_data = null;
$json_file = '.database.local';
$detailed_log_file = '../cache/cron_system_log.json';

// Try detailed log first
if (file_exists($detailed_log_file)) {
    $system_log_data = json_decode(file_get_contents($detailed_log_file), true);
    if (isset($system_log_data['timestamp'])) {
        $last_cron_run_time = $system_log_data['timestamp'];
    }
}
// Fallback to legacy file
elseif (file_exists($json_file)) {
    $data = json_decode(file_get_contents($json_file), true);
    if (isset($data['last_run'])) {
        $last_cron_run_time = $data['last_run'];
    }
}

// Get Cron Logs from database
$cron_logs = [];
$check_logs_table = $conn->query("SHOW TABLES LIKE 'cron_logs'");
if ($check_logs_table->num_rows > 0) {
    $log_result = $conn->query("SELECT * FROM cron_logs ORDER BY run_time DESC LIMIT 10");
    if ($log_result) {
        $cron_logs = $log_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Determine System Health (Use UTC for diff calculation)
$system_health = 'unknown';
$health_message = 'Veri yok';
if ($last_cron_run_time) {
    $last_run_utc = strtotime($last_cron_run_time . ' UTC'); // Parse as UTC
    $diff = time() - $last_run_utc; // time() is UTC (unix timestamp is timezone independent, but ensures we compare apples to apples if server time is correct)
    // Actually, time() returns current timestamp. strtotime(UTC string) gives timestamp.
    // If server time is not UTC, we might have issues.
    // Safest: new DateTime('now', new DateTimeZone('UTC'))->getTimestamp() - new DateTime($last, new DateTimeZone('UTC'))->getTimestamp()
    
    $now_utc = new DateTime('now', new DateTimeZone('UTC'));
    $last_run_date = new DateTime($last_cron_run_time, new DateTimeZone('UTC'));
    $diff = $now_utc->getTimestamp() - $last_run_date->getTimestamp();

    if ($diff < 3600) { // Less than 1 hour
        $system_health = 'good';
        $health_message = 'Sistem sağlıklı çalışıyor.';
    } elseif ($diff < 86400) { // Less than 24 hours
        $system_health = 'warning';
        $health_message = 'Son 24 saatte çalışmış ancak gecikme olabilir.';
    } else {
        $system_health = 'error';
        $health_message = 'Cron uzun süredir çalışmıyor!';
    }
}

$site = isset($site) ? $site : ['favicon' => 'icon.ico'];
$basePath = isset($basePath) ? $basePath : '';

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cron Ayarları - Yönetim Paneli</title>
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath . '/' . ltrim($site['favicon'], '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath . '/' . ltrim($site['favicon'], '/'); ?>" type="image/x-icon">
    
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
            --border-color: rgba(255,255,255,0.1);
            --muted-color: #adb5bd;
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
            --border-color: rgba(0,0,0,0.1);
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
        
        /* Layout Structure */
        .sidebar {
            position: fixed; left: 0; top: 0; height: 100vh; width: var(--sidebar-width);
            background: var(--card-bg); color: var(--text-color); overflow-y: auto;
            transition: all var(--transition-speed) ease; z-index: 1000;
            box-shadow: 1px 0 10px rgba(0,0,0,0.05);
        }
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar-header {padding: 20px; text-align: center;}
        .sidebar-header img {max-width: 120px; margin-bottom: 10px; transition: all var(--transition-speed) ease;}
        .sidebar.collapsed .sidebar-header h5, .sidebar.collapsed .nav-item span {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .nav-menu {padding: 15px 0;}
        .nav-item {
            padding: 12px 20px; display: flex; align-items: center; cursor: pointer;
            transition: all var(--transition-speed); border-radius: 8px; margin: 5px 10px;
            color: var(--gray-medium); text-decoration: none;
        }
        .nav-item:hover {background: var(--gray-light); color: var(--primary-color);}
        .nav-item.active {background: var(--primary-color); color: white;}
        .nav-item i {margin-right: 10px; width: 20px; text-align: center; font-size: 1.1rem;}
        
        .topbar {
            position: fixed; top: 0; left: var(--sidebar-width); right: 0; height: var(--topbar-height);
            background: var(--card-bg); display: flex; align-items: center; padding: 0 25px;
            z-index: 999; transition: all var(--transition-speed) ease;
            box-shadow: 0 1px 10px rgba(0,0,0,0.05);
        }
        .topbar.sidebar-collapsed {left: var(--sidebar-collapsed-width);}
        .toggle-sidebar {
            font-size: 1.2rem; cursor: pointer; width: 40px; height: 40px;
            display: flex; align-items: center; justify-content: center; border-radius: 50%;
            transition: all var(--transition-speed) ease; color: var(--gray-medium);
        }
        .toggle-sidebar:hover {background: var(--gray-light); color: var(--primary-color);}
        
        .main-content {
            margin-left: var(--sidebar-width); padding: calc(var(--topbar-height) + 20px) 25px 25px;
            transition: all var(--transition-speed) ease; min-height: 100vh;
        }
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
        
        /* Card Styles */
        .card {
            background: var(--card-bg); border-radius: var(--border-radius);
            box-shadow: var(--box-shadow); border: none; margin-bottom: 25px; overflow: hidden;
        }
        .card-header {
            background: transparent; border-bottom: 1px solid var(--border-color);
            padding: 20px; font-weight: 600; display: flex; justify-content: space-between; align-items: center;
        }
        .card-header h5 {margin: 0; color: var(--dark-color);}
        .card-body {padding: 20px;}
        
        /* User Info */
        .user-info {margin-left: auto; position: relative;}
        .user-info-content {
            display: flex; align-items: center; padding: 8px 15px; border-radius: 50px;
            cursor: pointer; transition: all var(--transition-speed) ease;
        }
        .user-info-content:hover {background: var(--gray-light);}
        .user-info img {width: 38px; height: 38px; border-radius: 50%; margin-right: 10px; object-fit: cover;}
        .user-details {display: flex; flex-direction: column;}
        .user-name {font-weight: 600; font-size: 0.9rem;}
        .user-role {font-size: 0.8rem; color: var(--gray-medium);}
        
        /* Dropdown */
        .user-dropdown {
            position: absolute; top: 100%; right: 0; background: var(--card-bg);
            border-radius: var(--border-radius); box-shadow: var(--box-shadow);
            min-width: 220px; opacity: 0; visibility: hidden; transform: translateY(10px);
            transition: all var(--transition-speed) ease; z-index: 1001; margin-top: 10px; overflow: hidden;
        }
        .user-dropdown.show {opacity: 1; visibility: visible; transform: translateY(0);}
        .user-dropdown-item {
            padding: 12px 20px; display: flex; align-items: center; color: var(--gray-dark);
            text-decoration: none; transition: all var(--transition-speed) ease;
        }
        .user-dropdown-item:hover {background: var(--gray-light); color: var(--primary-color);}
        .user-dropdown-item i {margin-right: 10px; width: 20px; text-align: center;}
        
        /* Table Styles */
        .table {color: var(--text-color); margin-bottom: 0;}
        .table th {background-color: var(--gray-light); color: var(--dark-color); font-weight: 600; border-bottom: none;}
        .table td {border-color: var(--border-color); vertical-align: middle;}
        .table-hover tbody tr:hover {background-color: var(--gray-light);}
        
        /* Badges */
        .badge-success {background-color: rgba(76, 201, 240, 0.1); color: var(--success-color);}
        .badge-warning {background-color: rgba(247, 37, 133, 0.1); color: var(--warning-color);}
        .badge-danger {background-color: rgba(230, 57, 70, 0.1); color: var(--danger-color);}
        .badge-info {background-color: rgba(67, 97, 238, 0.1); color: var(--primary-color);}
        
        /* Forms */
        .form-control, .form-select {
            background-color: var(--body-bg); border: 1px solid var(--border-color);
            color: var(--text-color); border-radius: 8px; padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            background-color: var(--body-bg); color: var(--text-color);
            border-color: var(--primary-color); box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
        }
        .form-label {color: var(--dark-color); font-weight: 500; margin-bottom: 8px;}
        
        /* Modal */
        .modal-content {background-color: var(--card-bg); color: var(--text-color); border-radius: var(--border-radius);}
        .modal-header, .modal-footer {border-color: var(--border-color);}
        .btn-close {filter: <?php echo $theme === 'dark' ? 'invert(1) grayscale(100%) brightness(200%)' : 'none'; ?>;}
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
        }
        
        /* Custom Cron Styles */
        .cron-command-box {
            background: var(--body-bg); border: 1px solid var(--border-color);
            padding: 15px; border-radius: 8px; font-family: monospace; color: var(--accent-color);
            overflow-x: auto;
        }
        
        /* Dark Theme Specific Overrides */
        body.dark-theme .text-muted { color: var(--muted-color) !important; }
        body.dark-theme h1, body.dark-theme h2, body.dark-theme h3,
        body.dark-theme h4, body.dark-theme h5, body.dark-theme h6 { color: var(--text-color) !important; }
        body.dark-theme .card-header h5 { color: var(--text-color) !important; }
        body.dark-theme .form-label { color: var(--text-color) !important; }
        .status-indicator {width: 12px; height: 12px; border-radius: 50%; display: inline-block; margin-right: 5px;}
        .status-good {background-color: var(--success-color); box-shadow: 0 0 5px var(--success-color);}
        .status-warning {background-color: var(--warning-color); box-shadow: 0 0 5px var(--warning-color);}
        .status-error {background-color: var(--danger-color); box-shadow: 0 0 5px var(--danger-color);}
        
    </style>
</head>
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
    
    <div class="ms-3 d-none d-md-block">
        <h5 class="mb-0 fw-bold">Cron Yönetimi</h5>
    </div>
    
    <!-- User Info -->
    <div class="user-info">
        <div class="user-info-content">
            <img src="<?php echo (!empty($profile_image) && file_exists($profile_image)) ? $profile_image : 'https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png'; ?>" alt="User">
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
            <div class="dropdown-divider" style="border-top: 1px solid var(--border-color); margin: 5px 0;"></div>
            <a href="logout.php" class="user-dropdown-item text-danger">
                <i class="fas fa-sign-out-alt"></i> Çıkış Yap
            </a>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
    
    <!-- Messages -->
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Status Overview -->
    <div class="row g-4 mb-4">
        <!-- Last Run Card -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: rgba(67, 97, 238, 0.1); color: var(--primary-color);">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Son Çalışma Zamanı</h6>
                        <h4 class="mb-0 fw-bold" id="lastRunTime">
                            <?php echo $last_cron_run_time ? formatToIstanbul($last_cron_run_time) : 'Hiç çalışmadı'; ?>
                        </h4>
                        <small class="<?php echo $system_health === 'good' ? 'text-success' : 'text-danger'; ?>">
                             (TSİ)
                        </small>
                        <?php if($system_log_data): ?>
                            <button class="btn btn-xs btn-link p-0 ms-2" data-bs-toggle="modal" data-bs-target="#systemLogModal">
                                <i class="fas fa-info-circle"></i> Detay
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- System Health Card -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: rgba(76, 201, 240, 0.1); color: var(--success-color);">
                        <i class="fas fa-heartbeat fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Sistem Sağlığı</h6>
                        <h4 class="mb-0 fw-bold text-capitalize" id="healthTitle">
                            <?php
                                if ($system_health == 'good') echo 'Sağlıklı';
                                elseif ($system_health == 'warning') echo 'Uyarı';
                                else echo 'Hata';
                            ?>
                        </h4>
                        <small class="text-muted" id="healthMessage">
                            <span class="status-indicator status-<?php echo $system_health; ?>" id="healthIndicator"></span>
                            <?php echo $health_message; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Jobs Card -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background: rgba(247, 37, 133, 0.1); color: var(--warning-color);">
                        <i class="fas fa-tasks fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Tanımlı Görevler</h6>
                        <h4 class="mb-0 fw-bold"><?php echo count($cron_jobs); ?></h4>
                        <small class="text-muted">
                            <?php echo count(array_filter($cron_jobs, function($j){return $j['status']=='active';})); ?> Aktif Görev
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- cPanel Setup Guide -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="fas fa-server me-2"></i>cPanel Cron Kurulumu</h5>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <p class="mb-3 text-muted">Sistemin düzenli çalışması için sunucunuzda (cPanel, Plesk vb.) aşağıdaki cron komutunu <strong>dakikada bir (* * * * *)</strong> çalışacak şekilde ayarlamalısınız.</p>
                    <div class="cron-command-box d-flex justify-content-between align-items-center">
                        <code id="cronCommand">php /home/dizininiz/public_html/crons/cron.php</code>
                        <button class="btn btn-sm btn-outline-primary ms-2" onclick="copyCommand()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i> "dizininiz" kısmını hosting kullanıcı adınız veya yolunuzla değiştirmeyi unutmayın.</small>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <i class="fas fa-cogs fa-5x text-muted opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Cron Jobs Table -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="fas fa-list-alt me-2"></i>Dahili Cron Görevleri</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCronModal">
                <i class="fas fa-plus me-1"></i>Yeni Görev Ekle
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Görev Adı</th>
                            <th>Zamanlama</th>
                            <th>Durum</th>
                            <th>Son Çalışma</th>
                            <th>Sonraki Çalışma</th>
                            <th>İstatistikler</th>
                            <th class="text-end pe-4">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($cron_jobs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted" style="background-color: var(--card-bg) !important; color: var(--muted-color) !important;">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                Henüz tanımlı görev yok
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($cron_jobs as $job): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?php echo htmlspecialchars($job['name']); ?></div>
                                    <?php if($job['description']): ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($job['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-info font-monospace"><?php echo htmlspecialchars($job['schedule']); ?></span></td>
                                <td>
                                    <?php if($job['status'] == 'active'): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $job['last_run'] ? date('d.m.Y H:i', strtotime($job['last_run'])) : '<span class="text-muted">-</span>'; ?>
                                </td>
                                <td>
                                    <?php echo $job['next_run'] ? date('d.m.Y H:i', strtotime($job['next_run'])) : '<span class="text-muted">-</span>'; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <span class="badge badge-success" title="Başarılı"><?php echo $job['success_count']; ?></span>
                                        <span class="badge badge-danger" title="Hata"><?php echo $job['error_count']; ?></span>
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="form_type" value="update_status">
                                        <input type="hidden" name="cron_id" value="<?php echo $job['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $job['status'] == 'active' ? 'inactive' : 'active'; ?>">
                                        <button type="submit" class="btn btn-sm btn-icon <?php echo $job['status'] == 'active' ? 'btn-outline-warning' : 'btn-outline-success'; ?>" title="<?php echo $job['status'] == 'active' ? 'Pasif Yap' : 'Aktif Yap'; ?>">
                                            <i class="fas fa-<?php echo $job['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                                        </button>
                                    </form>
                                    
                                    <form method="post" class="d-inline" onsubmit="return confirm('Bu görevi silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="form_type" value="delete_cron">
                                        <input type="hidden" name="cron_id" value="<?php echo $job['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Execution Logs -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-history me-2"></i>Son Cron Çalışma Kayıtları</h5>
            <form method="post" onsubmit="return confirm('Tüm logları temizlemek istediğinize emin misiniz?');">
                <input type="hidden" name="form_type" value="clear_logs">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-trash-alt me-1"></i>Logları Temizle
                </button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Tarih</th>
                            <th>Durum</th>
                            <th>Mesaj</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($cron_logs)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted" style="background-color: var(--card-bg) !important; color: var(--muted-color) !important;">
                                Log kaydı bulunamadı.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($cron_logs as $log): ?>
                            <tr>
                                <td class="ps-4" style="width: 200px;">
                                    <?php echo date('d.m.Y H:i:s', strtotime($log['run_time'])); ?>
                                </td>
                                <td style="width: 150px;">
                                    <?php if($log['status'] == 'success'): ?>
                                        <span class="badge badge-success">Başarılı</span>
                                    <?php elseif($log['status'] == 'error'): ?>
                                        <span class="badge badge-danger">Hata</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning"><?php echo htmlspecialchars($log['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code class="text-muted"><?php echo htmlspecialchars(substr($log['message'], 0, 100)); ?><?php echo strlen($log['message']) > 100 ? '...' : ''; ?></code>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- System Log Modal -->
<?php if($system_log_data): ?>
<div class="modal fade" id="systemLogModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Son Çalışma Detayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <strong>Zaman:</strong> <?php echo formatToIstanbul($system_log_data['timestamp'] ?? null); ?>
                </div>
                <div class="mb-2">
                    <strong>Sunucu IP:</strong> <?php echo $system_log_data['server_ip'] ?? '-'; ?>
                </div>
                <div class="mb-2">
                    <strong>Domain:</strong> <?php echo $system_log_data['domain'] ?? '-'; ?>
                </div>
                <div class="mb-2">
                    <strong>Süre:</strong> <?php echo $system_log_data['duration'] ?? '0'; ?> sn
                </div>
                <hr>
                <h6>İşlem Günlüğü:</h6>
                <ul class="list-group list-group-flush small">
                    <?php if(isset($system_log_data['actions']) && is_array($system_log_data['actions'])): ?>
                        <?php foreach($system_log_data['actions'] as $action): ?>
                            <li class="list-group-item px-0 py-1 border-0">
                                <i class="fas fa-check small text-success me-2"></i> <?php echo htmlspecialchars($action); ?>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item px-0">Kayıt yok.</li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Cron Modal -->
<div class="modal fade" id="addCronModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Cron Görevi Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="form_type" value="add_cron">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Görev Adı</label>
                        <input type="text" name="name" class="form-control" required placeholder="Örn: Günlük Yedekleme">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Komut / Dosya Yolu</label>
                        <input type="text" name="command" class="form-control" required placeholder="Örn: backup.php">
                        <div class="form-text">Çalıştırılacak dosyanın yolu veya komut.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Zamanlama</label>
                        <select name="schedule" class="form-select" required>
                            <option value="">Seçiniz...</option>
                            <option value="* * * * *">Her Dakika (* * * * *)</option>
                            <option value="0 * * * *">Her Saat Başı (0 * * * *)</option>
                            <option value="0 0 * * *">Her Gün Gece (0 0 * * *)</option>
                            <option value="0 0 * * 0">Her Hafta (0 0 * * 0)</option>
                            <option value="0 0 1 * *">Her Ayın Biri (0 0 1 * *)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar Toggle
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const topbar = document.querySelector('.topbar');
    
    document.querySelector('.toggle-sidebar').addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('sidebar-collapsed');
        topbar.classList.toggle('sidebar-collapsed');
        
        const isCollapsed = sidebar.classList.contains('collapsed');
        document.cookie = `sidebar_collapsed=${isCollapsed}; path=/; max-age=31536000`;
    });

    // Mobile View Check
    function checkMobileView() {
        if (window.innerWidth <= 992) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('sidebar-collapsed');
            topbar.classList.add('sidebar-collapsed');
            
            document.querySelector('.toggle-sidebar').addEventListener('click', function(e) {
                e.stopPropagation();
                sidebar.classList.toggle('active');
            });
            
            document.addEventListener('click', function(e) {
                if (!sidebar.contains(e.target) && !document.querySelector('.toggle-sidebar').contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            });
        }
    }
    
    window.addEventListener('load', checkMobileView);
    window.addEventListener('resize', checkMobileView);

    // User Dropdown
    const userInfo = document.querySelector('.user-info');
    const userDropdown = document.querySelector('.user-dropdown');
    
    userInfo.addEventListener('click', function(e) {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
    });
    
    document.addEventListener('click', function() {
        userDropdown.classList.remove('show');
    });

    // Copy Command Function
    function copyCommand() {
        const commandText = document.getElementById('cronCommand').innerText;
        navigator.clipboard.writeText(commandText).then(function() {
            alert('Cron komutu kopyalandı!');
        }, function(err) {
            console.error('Kopyalama hatası: ', err);
        });
    }

    // Live Status Update (Poll every 5 seconds)
    function updateStatus() {
        fetch('cron_settings.php?action=get_status')
            .then(response => response.json())
            .then(data => {
                // Update Last Run Time
                document.getElementById('lastRunTime').textContent = data.last_run_formatted;
                
                // Update Health
                const healthTitle = document.getElementById('healthTitle');
                healthTitle.textContent = data.health_text;
                
                const healthMessage = document.getElementById('healthMessage');
                healthMessage.innerHTML = `<span class="status-indicator status-${data.health}" id="healthIndicator"></span> ${data.health_message}`;
            })
            .catch(err => console.error('Status update failed', err));
    }

    // Start polling
    setInterval(updateStatus, 5000);
</script>
</body>
</html>
