<?php
// Veritabanı bağlantısını include et
include('../database.php');
date_default_timezone_set('Europe/Istanbul');

// Oturum başlat
session_start();

// Yalnızca yetkili kullanıcılar erişebilsin
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

// Konfigürasyon dosyasını dahil et
require_once('config.php');

// Mevcut sayfanın adını al
$currentPage = basename($_SERVER['PHP_SELF']);

// Kullanıcı adını session'dan al
$username = $_SESSION["username"] ?? null;
if (!$username) {
    header("Location: login.php");
    exit;
}

// Kullanıcı bilgilerini veritabanından al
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
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light";
}

// Projeler tablosunu oluştur (yoksa) - Detaylı yapı
$create_table_query = "CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255),
    description TEXT,
    content TEXT,
    image VARCHAR(500),
    gallery TEXT,
    category VARCHAR(100),
    status ENUM('planning', 'active', 'completed', 'cancelled', 'paused', 'ongoing') DEFAULT 'planning',
    start_date DATE,
    end_date DATE,
    budget DECIMAL(10,2) DEFAULT 0,
    location VARCHAR(255),
    coordinator VARCHAR(255),
    coordinator_contact VARCHAR(255),
    partners TEXT,
    goals TEXT,
    results TEXT,
    featured BOOLEAN DEFAULT FALSE,
    priority INT DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table_query);

// Eski 'responsible' sütunu varsa 'coordinator' olarak güncelle
$alter_query = "ALTER TABLE projects
    ADD COLUMN IF NOT EXISTS slug VARCHAR(255) AFTER title,
    ADD COLUMN IF NOT EXISTS content TEXT AFTER description,
    ADD COLUMN IF NOT EXISTS gallery TEXT AFTER image,
    ADD COLUMN IF NOT EXISTS category VARCHAR(100) AFTER gallery,
    ADD COLUMN IF NOT EXISTS location VARCHAR(255) AFTER budget,
    ADD COLUMN IF NOT EXISTS coordinator VARCHAR(255) AFTER location,
    ADD COLUMN IF NOT EXISTS coordinator_contact VARCHAR(255) AFTER coordinator,
    ADD COLUMN IF NOT EXISTS partners TEXT AFTER coordinator_contact,
    ADD COLUMN IF NOT EXISTS goals TEXT AFTER partners,
    ADD COLUMN IF NOT EXISTS results TEXT AFTER goals,
    ADD COLUMN IF NOT EXISTS featured BOOLEAN DEFAULT FALSE AFTER results,
    ADD COLUMN IF NOT EXISTS priority INT DEFAULT 0 AFTER featured,
    ADD COLUMN IF NOT EXISTS active BOOLEAN DEFAULT TRUE AFTER priority,
    ADD COLUMN IF NOT EXISTS meta_title VARCHAR(255) AFTER active,
    ADD COLUMN IF NOT EXISTS meta_description TEXT AFTER meta_title,
    ADD COLUMN IF NOT EXISTS meta_keywords TEXT AFTER meta_description";
$conn->query($alter_query);

// Status enum'una 'ongoing' ekle
$conn->query("ALTER TABLE projects MODIFY COLUMN status ENUM('planning', 'active', 'completed', 'cancelled', 'paused', 'ongoing') DEFAULT 'planning'");

// Form gönderildiğinde işlemleri yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["form_type"])) {
        $form_type = $_POST["form_type"];
        
        switch ($form_type) {
            case 'add_project':
                $title = $_POST["project_title"] ?? '';
                $slug = $_POST["project_slug"] ?? strtolower(str_replace(' ', '-', $title));
                $description = $_POST["project_description"] ?? '';
                $content = $_POST["project_content"] ?? '';
                $category = $_POST["project_category"] ?? '';
                $status = $_POST["project_status"] ?? 'planning';
                $start_date = $_POST["start_date"] ?? null;
                $end_date = $_POST["end_date"] ?? null;
                $budget = $_POST["budget"] ?? 0;
                $location = $_POST["location"] ?? '';
                $coordinator = $_POST["coordinator"] ?? '';
                $coordinator_contact = $_POST["coordinator_contact"] ?? '';
                $partners = $_POST["partners"] ?? '';
                $goals = $_POST["goals"] ?? '';
                $results = $_POST["results"] ?? '';
                $featured = isset($_POST["featured"]) ? 1 : 0;
                $priority = $_POST["priority"] ?? 0;
                $meta_title = $_POST["meta_title"] ?? '';
                $meta_description = $_POST["meta_description"] ?? '';
                $meta_keywords = $_POST["meta_keywords"] ?? '';
                
                // Proje resmi yükleme
                $image_path = '';
                if (!empty($_FILES["project_image"]["name"])) {
                    $targetDir = "../uploads/projects/";
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = time() . "_" . basename($_FILES["project_image"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES["project_image"]["tmp_name"], $targetFilePath)) {
                        $image_path = "uploads/projects/" . $fileName;
                    }
                }
                
                $sql = "INSERT INTO projects (title, slug, description, content, category, status, start_date, end_date, budget, location, coordinator, coordinator_contact, partners, goals, results, featured, priority, image, meta_title, meta_description, meta_keywords, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssdsssssssissss", $title, $slug, $description, $content, $category, $status, $start_date, $end_date, $budget, $location, $coordinator, $coordinator_contact, $partners, $goals, $results, $featured, $priority, $image_path, $meta_title, $meta_description, $meta_keywords);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Proje başarıyla eklendi.";
                } else {
                    $_SESSION['error_message'] = "Proje eklenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'edit_project':
                $project_id = $_POST["project_id"] ?? 0;
                $title = $_POST["project_title"] ?? '';
                $slug = $_POST["project_slug"] ?? strtolower(str_replace(' ', '-', $title));
                $description = $_POST["project_description"] ?? '';
                $content = $_POST["project_content"] ?? '';
                $category = $_POST["project_category"] ?? '';
                $status = $_POST["project_status"] ?? 'planning';
                $start_date = $_POST["start_date"] ?? null;
                $end_date = $_POST["end_date"] ?? null;
                $budget = $_POST["budget"] ?? 0;
                $location = $_POST["location"] ?? '';
                $coordinator = $_POST["coordinator"] ?? '';
                $coordinator_contact = $_POST["coordinator_contact"] ?? '';
                $partners = $_POST["partners"] ?? '';
                $goals = $_POST["goals"] ?? '';
                $results = $_POST["results"] ?? '';
                $featured = isset($_POST["featured"]) ? 1 : 0;
                $priority = $_POST["priority"] ?? 0;
                $meta_title = $_POST["meta_title"] ?? '';
                $meta_description = $_POST["meta_description"] ?? '';
                $meta_keywords = $_POST["meta_keywords"] ?? '';
                
                // Mevcut resmi al
                $current_image_query = "SELECT image FROM projects WHERE id = ?";
                $stmt = $conn->prepare($current_image_query);
                $stmt->bind_param("i", $project_id);
                $stmt->execute();
                $current_result = $stmt->get_result();
                $current_data = $current_result->fetch_assoc();
                $image_path = $current_data['image'] ?? '';
                $stmt->close();
                
                // Yeni resim yüklendiyse
                if (!empty($_FILES["project_image"]["name"])) {
                    // Eski resmi sil
                    if ($image_path && file_exists("../" . $image_path)) {
                        unlink("../" . $image_path);
                    }
                    
                    $targetDir = "../uploads/projects/";
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = time() . "_" . basename($_FILES["project_image"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES["project_image"]["tmp_name"], $targetFilePath)) {
                        $image_path = "uploads/projects/" . $fileName;
                    }
                }
                
                $sql = "UPDATE projects SET title=?, slug=?, description=?, content=?, category=?, status=?, start_date=?, end_date=?, budget=?, location=?, coordinator=?, coordinator_contact=?, partners=?, goals=?, results=?, featured=?, priority=?, image=?, meta_title=?, meta_description=?, meta_keywords=?, updated_at=NOW() WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssdsssssssissssi", $title, $slug, $description, $content, $category, $status, $start_date, $end_date, $budget, $location, $coordinator, $coordinator_contact, $partners, $goals, $results, $featured, $priority, $image_path, $meta_title, $meta_description, $meta_keywords, $project_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Proje başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "Proje güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'delete_project':
                $project_id = $_POST["project_id"] ?? 0;
                
                // Proje resmini al ve sil
                $image_query = "SELECT image FROM projects WHERE id = ?";
                $stmt = $conn->prepare($image_query);
                $stmt->bind_param("i", $project_id);
                $stmt->execute();
                $image_result = $stmt->get_result();
                $image_data = $image_result->fetch_assoc();
                $stmt->close();
                
                if ($image_data && $image_data['image'] && file_exists("../" . $image_data['image'])) {
                    unlink("../" . $image_data['image']);
                }
                
                $sql = "DELETE FROM projects WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $project_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Proje başarıyla silindi.";
                } else {
                    $_SESSION['error_message'] = "Proje silinirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
        }
        
        // Sayfayı yenile
        header("Location: projeler.php");
        exit;
    }
}

// Projeleri çek
$projects_query = "SELECT * FROM projects ORDER BY created_at DESC";
$projects_result = $conn->query($projects_query);
$projects = $projects_result ? $projects_result->fetch_all(MYSQLI_ASSOC) : [];

// Proje istatistikleri
$planning_count = count(array_filter($projects, function($p) { return $p['status'] == 'planning'; }));
$active_count = count(array_filter($projects, function($p) { return $p['status'] == 'active'; }));
$completed_count = count(array_filter($projects, function($p) { return $p['status'] == 'completed'; }));
$total_budget = array_sum(array_column($projects, 'budget'));
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proje Yönetimi - Hacıkışla Köyü Derneği</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #28a745; --warning-color: #ffc107; --danger-color: #dc3545;
            --text-color: #ffffff; --body-bg: #121212; --card-bg: #1e1e1e;
            --border-color: rgba(255,255,255,0.2); --input-bg: #2d3748; --input-color: #ffffff;
            --muted-color: #adb5bd; --table-header-bg: #2d3748; --table-header-color: #ffffff;
            <?php else: ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #28a745; --warning-color: #ffc107; --danger-color: #dc3545;
            --text-color: #111827; --body-bg: #f9fafb; --card-bg: #ffffff;
            --border-color: rgba(0,0,0,0.1); --input-bg: #ffffff; --input-color: #111827;
            --muted-color: #6c757d; --table-header-bg: #f8f9fa; --table-header-color: #495057;
            <?php endif; ?>
            --sidebar-width: 260px; --sidebar-collapsed-width: 70px; --topbar-height: 70px;
        }
        * {margin: 0; padding: 0; box-sizing: border-box;}
        body {font-family: 'Inter', sans-serif; background: var(--body-bg); color: var(--text-color);}
        .sidebar {position: fixed; left: 0; top: 0; height: 100vh; width: var(--sidebar-width); background: var(--card-bg); z-index: 1000; transition: all 0.3s;}
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar-header {padding: 20px; text-align: center;}
        .sidebar-header img {max-width: 120px; margin-bottom: 10px;}
        .nav-menu {padding: 15px 0;}
        .nav-item {padding: 12px 20px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; border-radius: 8px; margin: 5px 10px; color: #6b7280;}
        .nav-item:hover {background: <?php echo $theme === 'dark' ? '#374151' : '#f3f4f6'; ?>; color: var(--primary-color);}
        .nav-item.active {background: var(--primary-color); color: white;}
        .nav-item i {margin-right: 10px; width: 20px; text-align: center;}
        .topbar {position: fixed; top: 0; left: var(--sidebar-width); right: 0; height: var(--topbar-height); background: var(--card-bg); display: flex; align-items: center; padding: 0 25px; z-index: 999; transition: all 0.3s;}
        .topbar.sidebar-collapsed {left: var(--sidebar-collapsed-width);}
        .toggle-sidebar {font-size: 1.2rem; cursor: pointer; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s; color: #6b7280;}
        .user-info {margin-left: auto; position: relative;}
        .user-info-content {display: flex; align-items: center; padding: 8px 15px; border-radius: 50px; cursor: pointer;}
        .user-info img {width: 38px; height: 38px; border-radius: 50%; margin-right: 10px;}
        .main-content {margin-left: var(--sidebar-width); padding: 0 15px 25px; padding-top: var(--topbar-height); transition: all 0.3s; min-height: 100vh;}
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
        .card {background: var(--card-bg); border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: 1px solid var(--border-color); margin-bottom: 25px;}
        .card-header {background: transparent; border-bottom: 1px solid var(--border-color); padding: 20px; font-weight: 600;}
        .card-body {padding: 20px;}
        .form-control, .form-select {background-color: var(--input-bg); border: 1px solid var(--border-color); color: var(--input-color); border-radius: 8px; padding: 10px 15px;}
        .form-label {color: var(--text-color); font-weight: 500; margin-bottom: 8px; display: block;}
        .modal-content {background-color: var(--card-bg); color: var(--text-color);}
        .modal-header {border-bottom: 1px solid var(--border-color);}
        .modal-footer {border-top: 1px solid var(--border-color);}
        .btn {border-radius: 8px; padding: 8px 16px; transition: all 0.3s;}
        .btn-primary {background-color: var(--primary-color); border-color: var(--primary-color);}
        .btn-success {background-color: var(--success-color); border-color: var(--success-color);}
        .btn-danger {background-color: var(--danger-color); border-color: var(--danger-color);}
        .table {color: var(--text-color);}
        .table-light {background-color: var(--table-header-bg) !important; color: var(--table-header-color) !important;}
        .table-light th {color: var(--table-header-color) !important; border-color: var(--border-color) !important;}
        .project-image {width: 80px; height: 60px; object-fit: cover; border-radius: 8px;}
        .status-planning {background-color: #6c757d; color: white;}
        .status-active {background-color: #0d6efd; color: white;}
        .status-ongoing {background-color: #17a2b8; color: white;}
        .status-completed {background-color: var(--success-color); color: white;}
        .status-cancelled {background-color: var(--danger-color); color: white;}
        .status-paused {background-color: var(--warning-color); color: white;}
        
        /* Tablo taşma düzeltmeleri */
        .table-responsive {overflow-x: auto;}
        .table td {vertical-align: middle; word-wrap: break-word;}
        .table td:nth-child(2) {max-width: 250px; min-width: 200px;}
        .table td:nth-child(2) strong {display: block; margin-bottom: 4px; color: var(--text-color) !important;}
        .table td:nth-child(2) small {display: block; color: var(--text-muted); line-height: 1.3; word-wrap: break-word; overflow-wrap: break-word;}
        
        /* Dark tema için tablo metinleri */
        .dark-theme .table td {color: var(--text-color) !important;}
        .dark-theme .table td strong {color: var(--text-color) !important;}
        .dark-theme .table th {color: var(--text-color) !important;}
        
        /* Dark tema için başlıklar ve kartlar */
        .dark-theme .card-header h5 {color: var(--text-color) !important;}
        .dark-theme h1, .dark-theme h2, .dark-theme h3, .dark-theme h4, .dark-theme h5, .dark-theme h6 {color: var(--text-color) !important;}
        .table td:nth-child(4), .table td:nth-child(5), .table td:nth-child(6) {min-width: 100px; white-space: nowrap;}
        .table td:nth-child(7) {min-width: 120px; text-align: right; white-space: nowrap;}
        .table td:nth-child(8) {min-width: 120px; text-align: center; white-space: nowrap;}
        
        @media (max-width: 768px) {
            .table td {font-size: 0.875rem; padding: 0.5rem 0.25rem;}
            .table td:nth-child(2) {max-width: 180px; min-width: 150px;}
            .btn-group-sm .btn {padding: 0.25rem 0.5rem; font-size: 0.75rem;}
        }
        
        /* Quill Editor Dark Theme */
        .dark-theme .ql-toolbar {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        .dark-theme .ql-container {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-color);
        }
        .dark-theme .ql-editor {
            color: var(--text-color);
        }
        .dark-theme .ql-toolbar .ql-stroke {
            stroke: var(--text-color);
        }
        .dark-theme .ql-toolbar .ql-fill {
            fill: var(--text-color);
        }
        .dark-theme .ql-toolbar button:hover {
            background-color: var(--hover-bg);
        }
        .dark-theme .ql-toolbar button.ql-active {
            background-color: var(--primary-color);
        }
        .dark-theme .ql-picker-label {
            color: var(--text-color);
        }
        .dark-theme .ql-picker-options {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        .dark-theme .ql-picker-item {
            color: var(--text-color);
        }
        .dark-theme .ql-picker-item:hover {
            background-color: var(--hover-bg);
        }
        .nav-menu a {text-decoration: none; color: inherit; display: block;}
        .text-muted {color: var(--muted-color) !important;}
        .card-body h4, .card-body p {color: var(--text-color);}
        .bg-light {background-color: <?php echo $theme === 'dark' ? '#374151' : '#f8f9fa'; ?> !important;}
        .table tbody tr {border-color: var(--border-color); background-color: var(--card-bg) !important;}
        .table th, .table td {border-color: var(--border-color); background-color: var(--card-bg) !important; color: var(--text-color) !important;}
        .table-hover tbody tr:hover {background-color: <?php echo $theme === 'dark' ? '#374151' : '#f5f5f5'; ?> !important;}
        .alert-success {background-color: <?php echo $theme === 'dark' ? '#1f2937' : '#d1edff'; ?>; border-color: var(--success-color); color: <?php echo $theme === 'dark' ? '#10b981' : '#0f5132'; ?>;}
        .alert-danger {background-color: <?php echo $theme === 'dark' ? '#1f2937' : '#f8d7da'; ?>; border-color: var(--danger-color); color: <?php echo $theme === 'dark' ? '#ef4444' : '#721c24'; ?>;}
        <?php if($theme === "dark"): ?>
        .table-striped > tbody > tr:nth-of-type(odd) > td,
        .table-striped > tbody > tr:nth-of-type(odd) > th {
            background-color: #2d3748 !important;
        }
        .table > tbody > tr > td,
        .table > tbody > tr > th,
        .table > thead > tr > td,
        .table > thead > tr > th {
            background-color: var(--card-bg) !important;
            color: var(--text-color) !important;
        }
        <?php endif; ?>
        .modal-xl .modal-content {background-color: var(--card-bg) !important; color: var(--text-color) !important;}
        .modal-xl .modal-body {background-color: var(--card-bg) !important; color: var(--text-color) !important;}
        .modal-xl .card {background-color: var(--card-bg) !important; border: 1px solid var(--border-color) !important;}
        .modal-xl .card-body {background-color: var(--card-bg) !important; color: var(--text-color) !important;}
        .modal-xl h4, .modal-xl h5, .modal-xl h6 {color: var(--text-color) !important;}
        .modal-xl p {color: var(--text-color) !important;}
        .modal-xl .card-title {color: var(--text-color) !important;}
        .modal-xl strong {color: var(--text-color) !important;}
        .modal-xl .alert {background-color: var(--card-bg) !important; border-color: var(--border-color) !important; color: var(--text-color) !important;}
        
        /* Sidebar collapsed durumu için düzeltme */
        .main-content.sidebar-collapsed {
            margin-left: 80px !important;
        }
        .topbar.sidebar-collapsed {
            left: 80px !important;
        }
        
        /* Sidebar collapsed durumunda yazıları gizle */
        .sidebar.collapsed .nav-item span {
            display: none;
        }
        .sidebar.collapsed .sidebar-header h5 {
            display: none;
        }
        .sidebar.collapsed {
            width: 80px;
        }
        .sidebar.collapsed .nav-item {
            text-align: center;
            padding: 0.75rem 0;
        }
        .sidebar.collapsed .nav-item i {
            margin-right: 0;
        }
        
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);} .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar {left: 0 !important;}
        }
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
    
    <!-- User Info -->
    <div class="user-info">
        <div class="user-info-content">
            <img src="<?php echo htmlspecialchars($userMenuConfig['profileImage']); ?>" alt="User">
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($name); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($admin_role); ?></div>
            </div>
            <i class="fas fa-chevron-down ms-2"></i>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
    <div class="container-fluid p-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">
                <i class="fas fa-project-diagram me-2"></i>Proje Yönetimi
            </h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                <i class="fas fa-plus me-1"></i> Yeni Proje Ekle
            </button>
        </div>

        <!-- Notification Alert -->
        <?php if(isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Project Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-clipboard-list fa-2x text-secondary mb-2"></i>
                        <h4><?php echo $planning_count; ?></h4>
                        <p class="mb-0">Planlama Aşamasında</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-play-circle fa-2x text-primary mb-2"></i>
                        <h4><?php echo $active_count; ?></h4>
                        <p class="mb-0">Aktif Projeler</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                        <h4><?php echo $completed_count; ?></h4>
                        <p class="mb-0">Tamamlanan</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-lira-sign fa-2x text-warning mb-2"></i>
                        <h4><?php echo number_format($total_budget, 0); ?> ₺</h4>
                        <p class="mb-0">Toplam Bütçe</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Projects Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Projeler</h5>
            </div>
            <div class="card-body">
                <?php if (empty($projects)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Henüz proje eklenmemiş</h5>
                    <p class="text-muted">İlk projenizi eklemek için "Yeni Proje Ekle" butonuna tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Resim</th>
                                <th>Proje Adı</th>
                                <th>Durum</th>
                                <th>Sorumlu</th>
                                <th>Başlangıç</th>
                                <th>Bitiş</th>
                                <th>Bütçe</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $project): ?>
                            <tr>
                                <td>
                                    <?php if ($project['image']): ?>
                                        <img src="<?php echo (strpos($project['image'], 'http') === 0 ? '' : '../') . htmlspecialchars($project['image']); ?>" alt="Proje" class="project-image">
                                    <?php else: ?>
                                        <div class="project-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($project['title']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($project['description'], 0, 50)) . (strlen($project['description']) > 50 ? '...' : ''); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $status_text = [
                                        'planning' => 'Planlama',
                                        'active' => 'Aktif',
                                        'ongoing' => 'Devam Ediyor',
                                        'completed' => 'Tamamlandı',
                                        'cancelled' => 'İptal',
                                        'paused' => 'Durduruldu'
                                    ];
                                    ?>
                                    <span class="badge status-<?php echo $project['status']; ?>">
                                        <?php echo $status_text[$project['status']] ?? $project['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($project['coordinator'] ?? $project['responsible'] ?? ''); ?></td>
                                <td><?php echo $project['start_date'] ? date('d.m.Y', strtotime($project['start_date'])) : '-'; ?></td>
                                <td><?php echo $project['end_date'] ? date('d.m.Y', strtotime($project['end_date'])) : '-'; ?></td>
                                <td><?php echo number_format($project['budget'], 2); ?> ₺</td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" onclick="viewProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-primary" onclick="editProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1" aria-labelledby="addProjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProjectModalLabel">Yeni Proje Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" enctype="multipart/form-data" id="projectForm">
                <input type="hidden" name="form_type" value="add_project" id="formType">
                <input type="hidden" name="project_id" value="" id="projectId">
                <div class="modal-body">
                    <!-- Nav tabs -->
                    <ul class="nav nav-tabs" id="projectTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button" role="tab">
                                <i class="fas fa-info-circle me-1"></i>Temel Bilgiler
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">
                                <i class="fas fa-list-alt me-1"></i>Detaylar
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="management-tab" data-bs-toggle="tab" data-bs-target="#management" type="button" role="tab">
                                <i class="fas fa-users me-1"></i>Yönetim
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button" role="tab">
                                <i class="fas fa-search me-1"></i>SEO
                            </button>
                        </li>
                    </ul>
                    
                    <!-- Tab panes -->
                    <div class="tab-content mt-3" id="projectTabContent">
                        <!-- Temel Bilgiler -->
                        <div class="tab-pane fade show active" id="basic" role="tabpanel">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="project_title" class="form-label">Proje Adı <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="project_title" name="project_title" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="project_slug" class="form-label">URL Slug</label>
                                    <input type="text" class="form-control" id="project_slug" name="project_slug">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="project_category" class="form-label">Kategori</label>
                                    <select class="form-select" id="project_category" name="project_category">
                                        <option value="">Kategori Seçin</option>
                                        <option value="Altyapı">Altyapı</option>
                                        <option value="Eğitim">Eğitim</option>
                                        <option value="Sağlık">Sağlık</option>
                                        <option value="Sosyal">Sosyal</option>
                                        <option value="Kültür">Kültür</option>
                                        <option value="Çevre">Çevre</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="project_status" class="form-label">Durum</label>
                                    <select class="form-select" id="project_status" name="project_status">
                                        <option value="planning">Planlama</option>
                                        <option value="active">Aktif</option>
                                        <option value="ongoing">Devam Ediyor</option>
                                        <option value="completed">Tamamlandı</option>
                                        <option value="cancelled">İptal</option>
                                        <option value="paused">Durduruldu</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="project_description" class="form-label">Kısa Açıklama</label>
                                <textarea class="form-control" id="project_description" name="project_description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="project_image" class="form-label">Proje Resmi</label>
                                <input type="file" class="form-control" id="project_image" name="project_image" accept="image/*">
                                <div class="form-text">Önerilen boyut: 800x600px</div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="priority" class="form-label">Öncelik</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="0">Normal</option>
                                        <option value="5">Orta</option>
                                        <option value="10">Yüksek</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="featured" name="featured">
                                        <label class="form-check-label" for="featured">Öne Çıkan Proje</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Detaylar -->
                        <div class="tab-pane fade" id="details" role="tabpanel">
                            <div class="mb-3">
                                <label for="project_content" class="form-label">Detaylı İçerik</label>
                                <div id="project_content_editor" style="height: 200px;"></div>
                                <textarea class="form-control d-none" id="project_content" name="project_content"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="goals" class="form-label">Hedefler</label>
                                <div id="goals_editor" style="height: 150px;"></div>
                                <textarea class="form-control d-none" id="goals" name="goals"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="results" class="form-label">Sonuçlar</label>
                                <div id="results_editor" style="height: 150px;"></div>
                                <textarea class="form-control d-none" id="results" name="results"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="start_date" class="form-label">Başlangıç Tarihi</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="end_date" class="form-label">Bitiş Tarihi</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="budget" class="form-label">Bütçe (₺)</label>
                                    <input type="number" class="form-control" id="budget" name="budget" step="0.01" min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="location" class="form-label">Konum</label>
                                    <input type="text" class="form-control" id="location" name="location">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Yönetim -->
                        <div class="tab-pane fade" id="management" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="coordinator" class="form-label">Koordinatör</label>
                                    <input type="text" class="form-control" id="coordinator" name="coordinator">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="coordinator_contact" class="form-label">Koordinatör İletişim</label>
                                    <input type="text" class="form-control" id="coordinator_contact" name="coordinator_contact">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="partners" class="form-label">Ortaklar</label>
                                <textarea class="form-control" id="partners" name="partners" rows="3"></textarea>
                                <div class="form-text">Proje ortaklarını virgülle ayırarak yazın</div>
                            </div>
                        </div>
                        
                        <!-- SEO -->
                        <div class="tab-pane fade" id="seo" role="tabpanel">
                            <div class="mb-3">
                                <label for="meta_title" class="form-label">Meta Başlık</label>
                                <input type="text" class="form-control" id="meta_title" name="meta_title" maxlength="60">
                                <div class="form-text">Önerilen: 50-60 karakter</div>
                            </div>
                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Açıklama</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="3" maxlength="160"></textarea>
                                <div class="form-text">Önerilen: 150-160 karakter</div>
                            </div>
                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Anahtar Kelimeler</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords">
                                <div class="form-text">Anahtar kelimeleri virgülle ayırın</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Proje Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Project Detail Modal -->
<div class="modal fade" id="projectDetailModal" tabindex="-1" aria-labelledby="projectDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="projectDetailModalLabel">Proje Detayları</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="projectDetailContent">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Yükleniyor...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<!-- Quill Rich Text Editor -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
    // Sidebar Toggle
    document.querySelector('.toggle-sidebar').addEventListener('click', function() {
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const topbar = document.querySelector('.topbar');
        
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('sidebar-collapsed');
        topbar.classList.toggle('sidebar-collapsed');
        
        // Save state
        const isCollapsed = sidebar.classList.contains('collapsed');
        document.cookie = `sidebar_collapsed=${isCollapsed}; path=/; max-age=31536000`;
    });

    // Mobile menu
    if (window.innerWidth <= 992) {
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    }

    function viewProject(id) {
        // Proje detaylarını modal'da göster
        const modal = new bootstrap.Modal(document.getElementById('projectDetailModal'));
        modal.show();
        
        // AJAX ile proje detaylarını yükle
        fetch('get_project_detail.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const project = data.project;
                    const statusText = {
                        'planning': 'Planlama',
                        'active': 'Aktif',
                        'ongoing': 'Devam Ediyor',
                        'completed': 'Tamamlandı',
                        'cancelled': 'İptal',
                        'paused': 'Durduruldu'
                    };
                    
                    document.getElementById('projectDetailContent').innerHTML = `
                        <div class="row">
                            <div class="col-md-8">
                                <h4>${project.title}</h4>
                                <p class="text-muted mb-3">${project.category || 'Kategori belirtilmemiş'}</p>
                                
                                <div class="mb-4">
                                    <h6>Açıklama</h6>
                                    <p>${project.description || 'Açıklama bulunmuyor'}</p>
                                </div>
                                
                                ${project.content ? `
                                <div class="mb-4">
                                    <h6>Detaylı İçerik</h6>
                                    <div>${project.content}</div>
                                </div>
                                ` : ''}
                                
                                ${project.goals ? `
                                <div class="mb-4">
                                    <h6>Hedefler</h6>
                                    <p>${project.goals}</p>
                                </div>
                                ` : ''}
                                
                                ${project.results ? `
                                <div class="mb-4">
                                    <h6>Sonuçlar</h6>
                                    <p>${project.results}</p>
                                </div>
                                ` : ''}
                                
                                ${project.partners ? `
                                <div class="mb-4">
                                    <h6>Ortaklar</h6>
                                    <p>${project.partners}</p>
                                </div>
                                ` : ''}
                            </div>
                            <div class="col-md-4">
                                ${project.image ? `
                                <div class="mb-3">
                                    <img src="${project.image.startsWith('http') ? project.image : '../' + project.image}" alt="Proje Resmi" class="img-fluid rounded">
                                </div>
                                ` : ''}
                                
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-title">Proje Bilgileri</h6>
                                        
                                        <div class="mb-2">
                                            <strong>Durum:</strong>
                                            <span class="badge status-${project.status} ms-1">
                                                ${statusText[project.status] || project.status}
                                            </span>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Başlangıç:</strong> ${project.start_date ? new Date(project.start_date).toLocaleDateString('tr-TR') : '-'}
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Bitiş:</strong> ${project.end_date ? new Date(project.end_date).toLocaleDateString('tr-TR') : '-'}
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Bütçe:</strong> ${parseFloat(project.budget || 0).toLocaleString('tr-TR')} ₺
                                        </div>
                                        
                                        ${project.location ? `
                                        <div class="mb-2">
                                            <strong>Konum:</strong> ${project.location}
                                        </div>
                                        ` : ''}
                                        
                                        ${project.coordinator ? `
                                        <div class="mb-2">
                                            <strong>Koordinatör:</strong> ${project.coordinator}
                                        </div>
                                        ` : ''}
                                        
                                        ${project.coordinator_contact ? `
                                        <div class="mb-2">
                                            <strong>İletişim:</strong> ${project.coordinator_contact}
                                        </div>
                                        ` : ''}
                                        
                                        <div class="mb-2">
                                            <strong>Öncelik:</strong> ${project.priority || 0}
                                        </div>
                                        
                                        ${project.featured == 1 ? `
                                        <div class="mb-2">
                                            <span class="badge bg-warning text-dark">Öne Çıkan</span>
                                        </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    document.getElementById('projectDetailContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            Proje detayları yüklenirken bir hata oluştu.
                        </div>
                    `;
                }
            })
            .catch(error => {
                document.getElementById('projectDetailContent').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Proje detayları yüklenirken bir hata oluştu: ${error.message}
                    </div>
                `;
            });
    }

    function editProject(id) {
        fetch('get_project_detail.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const project = data.project;
                    
                    // Modal başlığını güncelle
                    document.getElementById('addProjectModalLabel').textContent = 'Proje Düzenle';
                    document.getElementById('submitBtn').textContent = 'Proje Güncelle';
                    
                    // Form tipini güncelle
                    document.getElementById('formType').value = 'edit_project';
                    document.getElementById('projectId').value = project.id;
                    
                    // Form alanlarını doldur
                    document.getElementById('project_title').value = project.title || '';
                    document.getElementById('project_slug').value = project.slug || '';
                    document.getElementById('project_category').value = project.category || '';
                    document.getElementById('project_status').value = project.status || 'planning';
                    document.getElementById('project_description').value = project.description || '';
                    document.getElementById('project_content').value = project.content || '';
                    document.getElementById('goals').value = project.goals || '';
                    document.getElementById('results').value = project.results || '';
                    document.getElementById('start_date').value = project.start_date || '';
                    document.getElementById('end_date').value = project.end_date || '';
                    document.getElementById('budget').value = project.budget || '';
                    document.getElementById('location').value = project.location || '';
                    document.getElementById('coordinator').value = project.coordinator || '';
                    document.getElementById('coordinator_contact').value = project.coordinator_contact || '';
                    document.getElementById('partners').value = project.partners || '';
                    document.getElementById('priority').value = project.priority || '0';
                    document.getElementById('featured').checked = project.featured == '1';
                    document.getElementById('meta_title').value = project.meta_title || '';
                    document.getElementById('meta_description').value = project.meta_description || '';
                    document.getElementById('meta_keywords').value = project.meta_keywords || '';
                    
                    // Modal'ı göster
                    new bootstrap.Modal(document.getElementById('addProjectModal')).show();
                } else {
                    alert('Proje bilgileri yüklenirken hata oluştu: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Proje bilgileri yüklenirken hata oluştu.');
            });
    }

    function deleteProject(id) {
        if (confirm('Bu projeyi silmek istediğinizden emin misiniz?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="form_type" value="delete_project">
                <input type="hidden" name="project_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function resetProjectForm() {
        // Modal başlığını sıfırla
        document.getElementById('addProjectModalLabel').textContent = 'Yeni Proje Ekle';
        document.getElementById('submitBtn').textContent = 'Proje Ekle';
        
        // Form tipini sıfırla
        document.getElementById('formType').value = 'add_project';
        document.getElementById('projectId').value = '';
        
        // Formu sıfırla
        document.getElementById('projectForm').reset();
        
        // İlk tab'ı aktif yap
        document.getElementById('basic-tab').click();
    }

    // Proje başlığından slug oluştur
    document.getElementById('project_title').addEventListener('input', function() {
        const title = this.value;
        const slug = title.toLowerCase()
            .replace(/ğ/g, 'g')
            .replace(/ü/g, 'u')
            .replace(/ş/g, 's')
            .replace(/ı/g, 'i')
            .replace(/ö/g, 'o')
            .replace(/ç/g, 'c')
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .trim('-');
        document.getElementById('project_slug').value = slug;
    });

    // Modal kapanırken formu sıfırla
    document.getElementById('addProjectModal').addEventListener('hidden.bs.modal', function () {
        resetProjectForm();
    });

    // Quill Rich Text Editors
    let contentQuill, goalsQuill, resultsQuill;
    
    document.addEventListener('DOMContentLoaded', function() {
        // Quill editör ayarları
        const quillOptions = {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    [{ 'indent': '-1'}, { 'indent': '+1' }],
                    ['link'],
                    [{ 'align': [] }],
                    ['clean']
                ]
            }
        };

        // Editörleri başlat
        contentQuill = new Quill('#project_content_editor', quillOptions);
        goalsQuill = new Quill('#goals_editor', quillOptions);
        resultsQuill = new Quill('#results_editor', quillOptions);

        // Form submit edildiğinde editör içeriklerini textarea'lara aktar
        document.getElementById('projectForm').addEventListener('submit', function() {
            document.getElementById('project_content').value = contentQuill.root.innerHTML;
            document.getElementById('goals').value = goalsQuill.root.innerHTML;
            document.getElementById('results').value = resultsQuill.root.innerHTML;
        });
    });
</script>

<script>
    // editProject fonksiyonunu güncelle - Quill editör desteği ile
    function editProject(id) {
        fetch('get_project_detail.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const project = data.project;
                    
                    // Modal başlığını güncelle
                    document.getElementById('addProjectModalLabel').textContent = 'Proje Düzenle';
                    document.getElementById('submitBtn').textContent = 'Proje Güncelle';
                    
                    // Form tipini güncelle
                    document.getElementById('formType').value = 'edit_project';
                    document.getElementById('projectId').value = project.id;
                    
                    // Form alanlarını doldur
                    document.getElementById('project_title').value = project.title || '';
                    document.getElementById('project_slug').value = project.slug || '';
                    document.getElementById('project_category').value = project.category || '';
                    document.getElementById('project_status').value = project.status || 'planning';
                    document.getElementById('project_description').value = project.description || '';
                    
                    // Quill editörlere içerik yükle
                    if (contentQuill) contentQuill.root.innerHTML = project.content || '';
                    if (goalsQuill) goalsQuill.root.innerHTML = project.goals || '';
                    if (resultsQuill) resultsQuill.root.innerHTML = project.results || '';
                    
                    document.getElementById('start_date').value = project.start_date || '';
                    document.getElementById('end_date').value = project.end_date || '';
                    document.getElementById('budget').value = project.budget || '';
                    document.getElementById('location').value = project.location || '';
                    document.getElementById('coordinator').value = project.coordinator || '';
                    document.getElementById('coordinator_contact').value = project.coordinator_contact || '';
                    document.getElementById('partners').value = project.partners || '';
                    document.getElementById('priority').value = project.priority || '0';
                    document.getElementById('featured').checked = project.featured == '1';
                    document.getElementById('meta_title').value = project.meta_title || '';
                    document.getElementById('meta_description').value = project.meta_description || '';
                    document.getElementById('meta_keywords').value = project.meta_keywords || '';
                    
                    // Modal'ı göster
                    new bootstrap.Modal(document.getElementById('addProjectModal')).show();
                } else {
                    alert('Proje bilgileri yüklenirken hata oluştu: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Proje bilgileri yüklenirken hata oluştu.');
            });
    }

    function resetProjectForm() {
        // Modal başlığını sıfırla
        document.getElementById('addProjectModalLabel').textContent = 'Yeni Proje Ekle';
        document.getElementById('submitBtn').textContent = 'Proje Ekle';
        
        // Form tipini sıfırla
        document.getElementById('formType').value = 'add_project';
        document.getElementById('projectId').value = '';
        
        // Formu sıfırla
        document.getElementById('projectForm').reset();
        
        // Quill editörleri temizle
        if (contentQuill) contentQuill.setContents([]);
        if (goalsQuill) goalsQuill.setContents([]);
        if (resultsQuill) resultsQuill.setContents([]);
        
        // İlk tab'ı aktif yap
        document.getElementById('basic-tab').click();
    }
</script>
</body>
</html>