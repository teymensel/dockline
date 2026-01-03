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

// İçerik tablosunu oluştur (yoksa)
$create_content_table = "CREATE TABLE IF NOT EXISTS content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT,
    type ENUM('news', 'announcement', 'page', 'event') DEFAULT 'news',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    featured BOOLEAN DEFAULT FALSE,
    image VARCHAR(500),
    author VARCHAR(100),
    publish_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_content_table);

// Kategoriler tablosunu oluştur (yoksa)
$create_categories_table = "CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#007bff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_categories_table);

// İçerikleri çek
$content_query = "SELECT * FROM content ORDER BY created_at DESC";
$content_result = $conn->query($content_query);
$contents = $content_result ? $content_result->fetch_all(MYSQLI_ASSOC) : [];

// Kategorileri çek
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);
$categories = $categories_result ? $categories_result->fetch_all(MYSQLI_ASSOC) : [];

// Form gönderildiğinde işlemleri yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["form_type"])) {
        $form_type = $_POST["form_type"];
        
        switch ($form_type) {
            case 'add_content':
                $title = $_POST["content_title"] ?? '';
                $content = $_POST["content_text"] ?? '';
                $type = $_POST["content_type"] ?? 'news';
                $status = $_POST["content_status"] ?? 'draft';
                $featured = isset($_POST["featured"]) ? 1 : 0;
                $publish_date = $_POST["publish_date"] ?? date('Y-m-d H:i:s');
                
                // İçerik resmi yükleme
                $image_path = '';
                if (!empty($_FILES["content_image"]["name"])) {
                    $targetDir = "../uploads/content/";
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = time() . "_" . basename($_FILES["content_image"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES["content_image"]["tmp_name"], $targetFilePath)) {
                        $image_path = "uploads/content/" . $fileName;
                    }
                }
                
                $sql = "INSERT INTO content (title, content, type, status, featured, image, author, publish_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssss", $title, $content, $type, $status, $featured, $image_path, $username, $publish_date);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "İçerik başarıyla eklendi.";
                } else {
                    $_SESSION['error_message'] = "İçerik eklenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'delete_content':
                $content_id = $_POST["content_id"] ?? 0;
                
                // İçerik resmini al ve sil
                $image_query = "SELECT image FROM content WHERE id = ?";
                $stmt = $conn->prepare($image_query);
                $stmt->bind_param("i", $content_id);
                $stmt->execute();
                $image_result = $stmt->get_result();
                $image_data = $image_result->fetch_assoc();
                $stmt->close();
                
                if ($image_data && $image_data['image'] && file_exists("../" . $image_data['image'])) {
                    unlink("../" . $image_data['image']);
                }
                
                $sql = "DELETE FROM content WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $content_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "İçerik başarıyla silindi.";
                } else {
                    $_SESSION['error_message'] = "İçerik silinirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'add_category':
                $cat_name = $_POST["category_name"] ?? '';
                $cat_description = $_POST["category_description"] ?? '';
                $cat_color = $_POST["category_color"] ?? '#007bff';
                
                $sql = "INSERT INTO categories (name, description, color) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $cat_name, $cat_description, $cat_color);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Kategori başarıyla eklendi.";
                } else {
                    $_SESSION['error_message'] = "Kategori eklenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
        }
        
        // Sayfayı yenile
        header("Location: icerik-yonetimi.php");
        exit;
    }
}

// İçerikleri yeniden çek
$content_query = "SELECT * FROM content ORDER BY created_at DESC";
$content_result = $conn->query($content_query);
$contents = $content_result ? $content_result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İçerik Yönetimi - Hacıkışla Köyü Derneği</title>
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
        .nav-item:hover {background: #f3f4f6; color: var(--primary-color);}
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
        .content-image {width: 80px; height: 60px; object-fit: cover; border-radius: 8px;}
        .status-draft {background-color: #6c757d; color: white;}
        .status-published {background-color: var(--success-color); color: white;}
        .status-archived {background-color: var(--warning-color); color: white;}
        .type-news {background-color: #0d6efd; color: white;}
        .type-announcement {background-color: var(--danger-color); color: white;}
        .type-page {background-color: #6f42c1; color: white;}
        .type-event {background-color: #20c997; color: white;}
        .nav-menu a {text-decoration: none; color: inherit; display: block;}
        .text-muted {color: var(--muted-color) !important;}
        .bg-warning {color: #000 !important;}
        .card-body h4, .card-body p {color: var(--text-color);}
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar.collapsed {width: 80px;}
        .sidebar.collapsed .nav-item {text-align: center; padding: 0.75rem 0;}
        .sidebar.collapsed .nav-item i {margin-right: 0;}
        .main-content.sidebar-collapsed {margin-left: 80px !important;}
        .topbar.sidebar-collapsed {left: 80px !important;}
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);} .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
        }

        /* Dark Theme Overrides */
        <?php if($theme === "dark"): ?>
        .text-muted { color: #adb5bd !important; }
        
        /* Card Content Colors */
        .card, .card-header, .card-body, .card-title, .card-text {
            color: #f8f9fa !important;
        }
        .card h1, .card h2, .card h3, .card h4, .card h5, .card h6, .card p, .card span {
            color: #f8f9fa;
        }
        .card i:not(.text-primary):not(.text-success):not(.text-warning):not(.text-secondary):not(.text-danger) {
            color: #f8f9fa !important;
        }
        
        /* Restore specific text colors */
        .text-primary { color: var(--primary-color) !important; }
        .text-success { color: var(--success-color) !important; }
        .text-warning { color: var(--warning-color) !important; }
        .text-secondary { color: var(--secondary-color) !important; }
        .text-danger { color: var(--danger-color) !important; }
        
        .form-control, .form-select {
            background-color: #2d3748;
            border-color: #4a5568;
            color: #f8f9fa;
        }
        .form-control:focus, .form-select:focus {
            background-color: #2d3748;
            color: #f8f9fa;
        }
        .modal-content { background-color: #1e1e1e; color: #f8f9fa; }
        .modal-header, .modal-footer { border-color: #4a5568; }
        .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
        .table { color: #f8f9fa; }
        .table-hover tbody tr:hover { background-color: #2d3748; }
        <?php endif; ?>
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
                <i class="fas fa-newspaper me-2"></i>İçerik Yönetimi
            </h1>
            <div class="btn-group">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContentModal">
                    <i class="fas fa-plus me-1"></i> Yeni İçerik
                </button>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="fas fa-tags me-1"></i> Kategori Ekle
                </button>
            </div>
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

        <!-- Content Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-newspaper fa-2x text-primary mb-2"></i>
                        <h4><?php echo count(array_filter($contents, function($c) { return $c['type'] == 'news'; })); ?></h4>
                        <p class="mb-0">Haberler</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-bullhorn fa-2x text-danger mb-2"></i>
                        <h4><?php echo count(array_filter($contents, function($c) { return $c['type'] == 'announcement'; })); ?></h4>
                        <p class="mb-0">Duyurular</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar fa-2x text-success mb-2"></i>
                        <h4><?php echo count(array_filter($contents, function($c) { return $c['type'] == 'event'; })); ?></h4>
                        <p class="mb-0">Etkinlikler</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-file-alt fa-2x text-warning mb-2"></i>
                        <h4><?php echo count(array_filter($contents, function($c) { return $c['type'] == 'page'; })); ?></h4>
                        <p class="mb-0">Sayfalar</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">İçerikler</h5>
            </div>
            <div class="card-body">
                <?php if (empty($contents)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Henüz içerik eklenmemiş</h5>
                    <p class="text-muted">İlk içeriğinizi eklemek için "Yeni İçerik" butonuna tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Resim</th>
                                <th>Başlık</th>
                                <th>Tür</th>
                                <th>Durum</th>
                                <th>Yazar</th>
                                <th>Tarih</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contents as $content): ?>
                            <tr>
                                <td>
                                    <?php if ($content['image']): ?>
                                        <img src="../<?php echo htmlspecialchars($content['image']); ?>" alt="İçerik" class="content-image">
                                    <?php else: ?>
                                        <div class="content-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($content['title']); ?></strong>
                                    <?php if ($content['featured']): ?>
                                        <span class="badge bg-warning ms-1">Öne Çıkan</span>
                                    <?php endif; ?>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr(strip_tags($content['content']), 0, 50)) . (strlen($content['content']) > 50 ? '...' : ''); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $type_text = [
                                        'news' => 'Haber',
                                        'announcement' => 'Duyuru',
                                        'page' => 'Sayfa',
                                        'event' => 'Etkinlik'
                                    ];
                                    ?>
                                    <span class="badge type-<?php echo $content['type']; ?>">
                                        <?php echo $type_text[$content['type']] ?? $content['type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $status_text = [
                                        'draft' => 'Taslak',
                                        'published' => 'Yayınlandı',
                                        'archived' => 'Arşivlendi'
                                    ];
                                    ?>
                                    <span class="badge status-<?php echo $content['status']; ?>">
                                        <?php echo $status_text[$content['status']] ?? $content['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($content['author']); ?></td>
                                <td><?php echo $content['publish_date'] ? date('d.m.Y H:i', strtotime($content['publish_date'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" onclick="editContent(<?php echo $content['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteContent(<?php echo $content['id']; ?>)">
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
        
        <!-- Add Content Modal -->
        <div class="modal fade" id="addContentModal" tabindex="-1" aria-labelledby="addContentModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addContentModalLabel">Yeni İçerik Ekle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_type" value="add_content">
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="content_title" class="form-label">Başlık <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="content_title" name="content_title" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="content_type" class="form-label">İçerik Türü</label>
                                    <select class="form-select" id="content_type" name="content_type">
                                        <option value="news">Haber</option>
                                        <option value="announcement">Duyuru</option>
                                        <option value="page">Sayfa</option>
                                        <option value="event">Etkinlik</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="content_text" class="form-label">İçerik</label>
                                <textarea class="form-control" id="content_text" name="content_text" rows="8"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="content_status" class="form-label">Durum</label>
                                    <select class="form-select" id="content_status" name="content_status">
                                        <option value="draft">Taslak</option>
                                        <option value="published">Yayınla</option>
                                        <option value="archived">Arşivle</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="publish_date" class="form-label">Yayın Tarihi</label>
                                    <input type="datetime-local" class="form-control" id="publish_date" name="publish_date" value="<?php echo date('Y-m-d\TH:i'); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Özellikler</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="featured" name="featured">
                                        <label class="form-check-label" for="featured">Öne Çıkan İçerik</label>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="content_image" class="form-label">İçerik Resmi</label>
                                <input type="file" class="form-control" id="content_image" name="content_image" accept="image/*">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" class="btn btn-primary">İçerik Ekle</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Add Category Modal -->
        <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addCategoryModalLabel">Yeni Kategori Ekle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post">
                        <input type="hidden" name="form_type" value="add_category">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="category_name" class="form-label">Kategori Adı <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="category_name" name="category_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="category_description" class="form-label">Açıklama</label>
                                <textarea class="form-control" id="category_description" name="category_description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="category_color" class="form-label">Renk</label>
                                <input type="color" class="form-control form-control-color" id="category_color" name="category_color" value="#007bff">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" class="btn btn-primary">Kategori Ekle</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Categories List Modal -->
        <div class="modal fade" id="categoriesModal" tabindex="-1" aria-labelledby="categoriesModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="categoriesModalLabel">Kategoriler</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <?php if (empty($categories)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Henüz kategori eklenmemiş</h5>
                        </div>
                        <?php else: ?>
                        <div class="row">
                            <?php foreach ($categories as $category): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <div style="width: 20px; height: 20px; background-color: <?php echo htmlspecialchars($category['color']); ?>; border-radius: 50%;"></div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($category['name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($category['description']); ?></small>
                                            </div>
                                            <div>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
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
        
            function editContent(id) {
                // İçerik düzenleme modalını aç
                alert('İçerik düzenleme: ' + id);
            }
        
            function deleteContent(id) {
                if (confirm('Bu içeriği silmek istediğinizden emin misiniz?')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="form_type" value="delete_content">
                        <input type="hidden" name="content_id" value="${id}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        
            function deleteCategory(id) {
                if (confirm('Bu kategoriyi silmek istediğinizden emin misiniz?')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="form_type" value="delete_category">
                        <input type="hidden" name="category_id" value="${id}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        
            // Show categories modal
            function showCategories() {
                const modal = new bootstrap.Modal(document.getElementById('categoriesModal'));
                modal.show();
            }
        
            // Auto-resize textarea
            document.addEventListener('DOMContentLoaded', function() {
                const textarea = document.getElementById('content_text');
                if (textarea) {
                    textarea.addEventListener('input', function() {
                        this.style.height = 'auto';
                        this.style.height = this.scrollHeight + 'px';
                    });
                }
            });
        </script>
        </body>
        </html>
    </div>
</div>