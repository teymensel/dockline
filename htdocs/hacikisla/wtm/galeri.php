<?php
require_once 'config.php';
require_once '../database.php';
date_default_timezone_set('Europe/Istanbul');

// Root konfigürasyonunu yükle
$rootConfig = require __DIR__ . '/../config.php';
$basePath = $rootConfig['base_path'] ?? '';

session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

if (isset($_SESSION["username"])) {
    $username = $_SESSION["username"];
} else {
    header("Location: login.php");
    exit;
}

$sql = "SELECT * FROM admin_settings WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $name = $row["name"];
    $surname = $row["surname"];
    $email = $row["email"];
    $admin_role = $row["admin_role"];
    $theme = isset($row["theme"]) ? $row["theme"] : "light";
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $email = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light";
}

// Galeri tablosunu oluştur
$gallery_table_sql = "CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    image VARCHAR(500),
    thumb VARCHAR(500),
    category VARCHAR(100),
    category_id INT DEFAULT 1,
    active TINYINT(1) DEFAULT 1,
    is_video TINYINT(1) DEFAULT 0,
    video_url VARCHAR(500),
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($gallery_table_sql);

// image sütununu kontrol et ve yoksa ekle
$check_column = $conn->query("SHOW COLUMNS FROM gallery LIKE 'image'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE gallery ADD COLUMN image VARCHAR(500) AFTER description");
}

// video_url sütununu kontrol et ve yoksa ekle
$check_column = $conn->query("SHOW COLUMNS FROM gallery LIKE 'video_url'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE gallery ADD COLUMN video_url VARCHAR(500) AFTER is_video");
}

// Galeri kategorileri tablosunu oluştur
$categories_table_sql = "CREATE TABLE IF NOT EXISTS gallery_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($categories_table_sql);

// Varsayılan kategori ekle
$default_category_sql = "INSERT IGNORE INTO gallery_categories (id, category_name, description, display_order) VALUES (1, 'Genel', 'Genel galeri kategorisi', 0)";
$conn->query($default_category_sql);

$success_message = "";
$error_message = "";

// Form işlemleri
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["add_gallery_item"])) {
        $title = $_POST["title"];
        $description = $_POST["description"];
        $category_id = $_POST["category_id"];
        $active = isset($_POST["active"]) ? 1 : 0;
        $is_video = isset($_POST["is_video"]) ? 1 : 0;
        $video_url = $_POST["video_url"] ?? '';
        
        $image_path = "";
        $thumb_path = "";
        
        if (!$is_video && isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
            $upload_dir = "../assets/images/gallery/";
            $thumb_dir = "../assets/images/gallery/thumbs/";
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            if (!file_exists($thumb_dir)) {
                mkdir($thumb_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES["image"]["name"]);
            $target_file = $upload_dir . $file_name;
            $thumb_file = $thumb_dir . $file_name;
            
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            $allowed_types = array("jpg", "jpeg", "png", "gif");
            
            if (in_array($imageFileType, $allowed_types)) {
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image_path = "/assets/images/gallery/" . $file_name;
                    $thumb_path = "/assets/images/gallery/thumbs/" . $file_name;
                    
                    if (extension_loaded('gd')) {
                        $source = imagecreatefromstring(file_get_contents($target_file));
                        if ($source) {
                            $width = imagesx($source);
                            $height = imagesy($source);
                            $thumb_width = 300;
                            $thumb_height = floor($height * ($thumb_width / $width));
                            
                            $thumb = imagecreatetruecolor($thumb_width, $thumb_height);
                            imagecopyresampled($thumb, $source, 0, 0, 0, 0, $thumb_width, $thumb_height, $width, $height);
                            
                            if ($imageFileType == "jpg" || $imageFileType == "jpeg") {
                                imagejpeg($thumb, $thumb_file, 80);
                            } elseif ($imageFileType == "png") {
                                imagepng($thumb, $thumb_file, 8);
                            } elseif ($imageFileType == "gif") {
                                imagegif($thumb, $thumb_file);
                            }
                            
                            imagedestroy($source);
                            imagedestroy($thumb);
                        }
                    } else {
                        copy($target_file, $thumb_file);
                    }
                } else {
                    $error_message = "Dosya yüklenirken bir hata oluştu.";
                }
            } else {
                $error_message = "Sadece JPG, JPEG, PNG ve GIF dosyaları yüklenebilir.";
            }
        } elseif ($is_video && !empty($video_url)) {
            if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches);
                if (isset($matches[1])) {
                    $video_id = $matches[1];
                    $thumb_path = "https://img.youtube.com/vi/" . $video_id . "/mqdefault.jpg";
                    $image_path = $video_url;
                } else {
                    $error_message = "Geçersiz YouTube URL'si.";
                }
            } else {
                $image_path = $video_url;
                $thumb_path = "/assets/images/video-placeholder.jpg";
            }
        }
        
        if (empty($error_message)) {
            $stmt = $conn->prepare("INSERT INTO gallery (title, description, image, thumb, category_id, active, is_video, video_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssiiis", $title, $description, $image_path, $thumb_path, $category_id, $active, $is_video, $video_url);
            
            if ($stmt->execute()) {
                $success_message = "Galeri öğesi başarıyla eklendi.";
                header("Location: galeri.php?success=1");
                exit;
            } else {
                $error_message = "Galeri öğesi eklenirken bir hata oluştu: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    
    elseif (isset($_POST["delete_gallery_item"])) {
        $id = $_POST["item_id"];
        
        $item_query = "SELECT * FROM gallery WHERE id = ?";
        $stmt = $conn->prepare($item_query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item_result = $stmt->get_result();
        $item = $item_result->fetch_assoc();
        
        if ($item) {
            if (!$item["is_video"]) {
                if (!empty($item["image"]) && file_exists("../" . $item["image"])) {
                    unlink("../" . $item["image"]);
                }
                if (!empty($item["thumb"]) && file_exists("../" . $item["thumb"])) {
                    unlink("../" . $item["thumb"]);
                }
            }
            
            $delete_stmt = $conn->prepare("DELETE FROM gallery WHERE id = ?");
            $delete_stmt->bind_param("i", $id);
            
            if ($delete_stmt->execute()) {
                $success_message = "Galeri öğesi başarıyla silindi.";
                header("Location: galeri.php?success=2");
                exit;
            } else {
                $error_message = "Galeri öğesi silinirken bir hata oluştu: " . $delete_stmt->error;
            }
            $delete_stmt->close();
        }
        $stmt->close();
    }
    
    elseif (isset($_POST["add_category"])) {
        $category_name = $_POST["category_name"];
        $description = $_POST["category_description"];
        $display_order = $_POST["display_order"];
        
        // Aynı kategori adı veya sıra numarası var mı kontrol et
        $check_stmt = $conn->prepare("SELECT id FROM gallery_categories WHERE category_name = ? OR display_order = ?");
        $check_stmt->bind_param("si", $category_name, $display_order);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error_message = "Bu kategori adı veya sıra numarası zaten kullanılıyor. Lütfen farklı bir ad veya sıra numarası seçin.";
        } else {
            $stmt = $conn->prepare("INSERT INTO gallery_categories (category_name, description, display_order) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $category_name, $description, $display_order);
            
            if ($stmt->execute()) {
                $success_message = "Kategori başarıyla eklendi.";
                header("Location: galeri.php?success=3");
                exit;
            } else {
                $error_message = "Kategori eklenirken bir hata oluştu: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
        $stmt->close();
    }
}

if (isset($_GET["success"])) {
    $success_code = $_GET["success"];
    switch ($success_code) {
        case 1:
            $success_message = "Galeri öğesi başarıyla eklendi.";
            break;
        case 2:
            $success_message = "Galeri öğesi başarıyla silindi.";
            break;
        case 3:
            $success_message = "Kategori başarıyla eklendi.";
            break;
    }
}

// Galeri kategorilerini çek
$category_query = "SELECT * FROM gallery_categories ORDER BY display_order ASC";
$categories = $conn->query($category_query)->fetch_all(MYSQLI_ASSOC);

// Galeri öğelerini çek
$gallery_query = "SELECT g.*, COALESCE(gc.category_name, g.category, 'Genel') as category_name
                  FROM gallery g
                  LEFT JOIN gallery_categories gc ON g.category_id = gc.id
                  GROUP BY g.id
                  ORDER BY g.date DESC";
$gallery_items = $conn->query($gallery_query)->fetch_all(MYSQLI_ASSOC);

// İstatistikler
$total_items = count($gallery_items);
$active_items = count(array_filter($gallery_items, function($item) { return $item['active'] == 1; }));
$video_items = count(array_filter($gallery_items, function($item) { return $item['is_video'] == 1; }));

$ipAddress = $_SERVER['REMOTE_ADDR'];
$loginTime = date("d.m.Y H:i:s");

// Aktif sayfa belirleme
$currentPage = basename($_SERVER['PHP_SELF']);

// Sidebar konfigürasyonu
$sidebarConfig = [
    'logo' => '../system/image/logo-png.png',
    'title' => 'Yönetim Paneli',
    'items' => [
        ['url' => 'index.php', 'icon' => 'fas fa-home', 'text' => 'Dashboard'],
        ['url' => 'general_settings.php', 'icon' => 'fas fa-cog', 'text' => 'Genel Ayarlar'],
        ['url' => 'members.php', 'icon' => 'fas fa-users', 'text' => 'Üyeler'],
        ['url' => 'icerik-yonetimi.php', 'icon' => 'fas fa-edit', 'text' => 'İçerik Yönetimi'],
        ['url' => 'etkinlikler.php', 'icon' => 'fas fa-calendar', 'text' => 'Etkinlikler'],
        ['url' => 'projeler.php', 'icon' => 'fas fa-project-diagram', 'text' => 'Projeler'],
        ['url' => 'galeri.php', 'icon' => 'fas fa-images', 'text' => 'Galeri'],
        ['url' => 'bagislar.php', 'icon' => 'fas fa-heart', 'text' => 'Bağışlar'],
        ['url' => 'reports.php', 'icon' => 'fas fa-chart-bar', 'text' => 'Raporlar'],
        ['url' => 'cron_settings.php', 'icon' => 'fas fa-clock', 'text' => 'Cron Ayarları'],
        ['url' => 'admin_settings.php', 'icon' => 'fas fa-user-cog', 'text' => 'Admin Ayarları']
    ]
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Yönetimi - Hacıkışla Köyü Derneği</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --danger-color: #e63946;
            --dark-color: #f8f9fa;
            --gray-dark: #e9ecef;
            --gray-medium: #adb5bd;
            --gray-light: #2d3748;
            --text-color: #f8f9fa;
            --body-bg: #121212;
            --card-bg: #1e1e1e;
            <?php else: ?>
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

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--card-bg);
            color: var(--text-color);
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            box-shadow: 1px 0 10px rgba(0,0,0,0.05);
            border-right: 1px solid rgba(0,0,0,0.05);
        }

        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .nav-item {text-align: center; padding: 0.75rem 0;}
        .sidebar.collapsed .nav-item i {margin-right: 0;}

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .sidebar-header img {
            max-width: 120px;
            margin-bottom: 10px;
            transition: all var(--transition-speed) ease;
        }
        
        .sidebar.collapsed .sidebar-header img {
            width: 40px;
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
            border: none;
            background: transparent;
        }

        .toggle-sidebar:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        
        .toggle-sidebar:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.25);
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

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            text-align: center;
            transition: all var(--transition-speed) ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark-color);
        }

        .stat-card p {
            color: var(--gray-medium);
            margin: 0;
            font-weight: 500;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .gallery-item {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: all var(--transition-speed) ease;
            position: relative;
        }

        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .gallery-item-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .gallery-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all var(--transition-speed) ease;
        }

        .gallery-item:hover .gallery-item-image img {
            transform: scale(1.05);
        }

        .gallery-item-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all var(--transition-speed) ease;
        }

        .gallery-item:hover .gallery-item-overlay {
            opacity: 1;
        }

        .gallery-item-actions {
            display: flex;
            gap: 10px;
        }

        .gallery-item-actions button {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: none;
            background: white;
            color: var(--gray-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            font-size: 1.1rem;
        }

        .gallery-item-actions button:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }

        .gallery-item-content {
            padding: 20px;
        }

        .gallery-item-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .gallery-item-category {
            font-size: 0.9rem;
            color: var(--gray-medium);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }

        .gallery-item-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .badge-custom {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .video-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-menu a {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .alert {
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            border: none;
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all var(--transition-speed) ease;
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid rgba(0,0,0,0.1);
            background: var(--gray-light);
            color: var(--text-color);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
            background: var(--card-bg);
        }

        .modal-content {
            background: var(--card-bg);
            color: var(--text-color);
            border-radius: var(--border-radius);
        }

        .modal-header {
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }

        .modal-footer {
            border-top: 1px solid rgba(0,0,0,0.1);
        }

        /* Responsive Improvements */
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .topbar { left: 0; }
            .gallery-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
        }
        
        @media (max-width: 767.98px) {
            .sidebar-header img { max-width: 40px; height: 40px; }
            .topbar { padding: 0 15px; }
            .main-content { padding: calc(var(--topbar-height) + 15px) 15px 15px; }
            .card-body { padding: 15px; }
            .gallery-grid { grid-template-columns: 1fr; }
            .stats-cards { grid-template-columns: 1fr; }
        }
        
        @media (max-width: 575.98px) {
            .sidebar-header img { max-width: 35px; height: 35px; }
            .topbar { height: 60px; }
            .main-content { padding: calc(60px + 15px) 10px 10px; }
            .card-body { padding: 12px; }
            .user-info .user-details { display: none; }
        }

        /* Dark tema için kategori kartları düzeltmesi */
        <?php if($theme === "dark"): ?>
        .card .card-body .card {
            background: #2d3748 !important;
            border: 1px solid #4a5568 !important;
        }
        
        .card .card-body .card .card-title {
            color: var(--text-color) !important;
        }
        
        .card .card-body .card .card-text {
            color: var(--gray-medium) !important;
        }
        
        .card .card-body .card small {
            color: var(--gray-medium) !important;
        }
        
        /* Kategoriler başlığı için dark tema düzeltmesi */
        .card-header h5 {
            color: var(--text-color) !important;
        }
        <?php endif; ?>

        /* Modal dark tema düzeltmeleri */
        <?php if($theme === "dark"): ?>
        .modal-content {
            background-color: var(--card-bg);
            color: var(--text-color);
        }
        
        .modal-header, .modal-footer {
            border-color: rgba(255,255,255,0.1);
        }
        
        .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        
        .form-control, .form-select {
            background-color: var(--body-bg) !important;
            color: var(--text-color) !important;
            border-color: rgba(255,255,255,0.1);
        }
        
        .form-control:focus, .form-select:focus {
            background-color: var(--body-bg) !important;
            color: var(--text-color) !important;
            border-color: var(--primary-color);
        }
        
        .form-label {
            color: var(--text-color);
        }
        
        .text-muted {
            color: var(--gray-medium) !important;
        }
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
    <div class="topbar">
        <div class="toggle-sidebar">
            <i class="fas fa-bars"></i>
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

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="fas fa-images me-2"></i>Galeri Yönetimi</h2>
                <p class="mb-0" style="color: var(--gray-medium);">Galeri öğelerini ve kategorilerini yönetin</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
                    <i class="fas fa-plus me-2"></i>Yeni Öğe Ekle
                </button>
            </div>
        </div>

        <!-- Hata ve Başarı Mesajları -->
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- İstatistik Kartları -->
        <div class="stats-cards">
            <div class="stat-card">
                <i class="fas fa-images icon"></i>
                <h3><?php echo $total_items; ?></h3>
                <p>Toplam Öğe</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-eye icon"></i>
                <h3><?php echo $active_items; ?></h3>
                <p>Aktif Öğe</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-video icon"></i>
                <h3><?php echo $video_items; ?></h3>
                <p>Video</p>
            </div>
        </div>

        <!-- Galeri Grid -->
        <?php if (!empty($gallery_items)): ?>
        <div class="gallery-grid">
            <?php foreach ($gallery_items as $item): ?>
            <div class="gallery-item">
                <div class="gallery-item-image">
                    <?php if ($item['is_video']): ?>
                        <div class="video-badge">
                            <i class="fas fa-video"></i> Video
                        </div>
                    <?php endif; ?>
                    <img src="<?php
                        $thumb = $item['thumb'] ?: '/assets/images/placeholder.jpg';
                        echo htmlspecialchars((strpos($thumb, 'http') === 0 ? '' : $basePath) . $thumb);
                    ?>"
                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                         onerror="this.onerror=null; this.src='<?php echo $basePath; ?>/assets/images/placeholder.jpg';">
                    <div class="gallery-item-overlay">
                        <div class="gallery-item-actions">
                            <button type="button" class="view-item" data-id="<?php echo $item['id']; ?>" title="Görüntüle">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button type="button" class="delete-item" data-id="<?php echo $item['id']; ?>" 
                                    data-bs-toggle="modal" data-bs-target="#deleteModal" title="Sil">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="gallery-item-content">
                    <h5 class="gallery-item-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                    <div class="gallery-item-category">
                        <i class="fas fa-folder me-1"></i>
                        <?php echo htmlspecialchars($item['category_name']); ?>
                    </div>
                    <?php if (!empty($item['description'])): ?>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?><?php echo strlen($item['description']) > 100 ? '...' : ''; ?></p>
                    <?php endif; ?>
                    <div class="gallery-item-badges">
                        <?php if ($item['active']): ?>
                            <span class="badge bg-success badge-custom">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary badge-custom">Pasif</span>
                        <?php endif; ?>
                        
                        <span class="badge bg-info badge-custom">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo date('d.m.Y', strtotime($item['date'])); ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-images fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Henüz galeri öğesi bulunmamaktadır</h5>
                <p class="text-muted">Yeni öğe eklemek için "Yeni Öğe Ekle" butonunu kullanabilirsiniz.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
                    <i class="fas fa-plus me-2"></i>İlk Öğeyi Ekle
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Kategoriler Bölümü -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-folder me-2"></i>Kategoriler</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="fas fa-plus me-1"></i>Yeni Kategori
                </button>
            </div>
            <div class="card-body">
                <?php if (!empty($categories)): ?>
                <div class="row">
                    <?php foreach ($categories as $category): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($category['category_name']); ?></h6>
                                <?php if (!empty($category['description'])): ?>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($category['description']); ?></p>
                                <?php endif; ?>
                                <small class="text-muted">Sıra: <?php echo $category['display_order']; ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-3">
                    <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                    <p class="text-muted mb-0">Henüz kategori bulunmamaktadır.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- Yeni Galeri Öğesi Ekleme Modal -->
    <div class="modal fade" id="addGalleryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Yeni Galeri Öğesi Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="title" class="form-label">Başlık</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Kategori Seçin</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Açıklama</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_video" name="is_video">
                                <label class="form-check-label" for="is_video">Video</label>
                            </div>
                        </div>
                        <div class="mb-3" id="imageUploadContainer">
                            <label for="image" class="form-label">Resim</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <small class="text-muted">Desteklenen formatlar: JPG, JPEG, PNG, GIF</small>
                        </div>
                        <div class="mb-3" id="videoUrlContainer" style="display: none;">
                            <label for="video_url" class="form-label">Video URL</label>
                            <input type="url" class="form-control" id="video_url" name="video_url" placeholder="YouTube video URL'si">
                            <small class="text-muted">Örnek: https://www.youtube.com/watch?v=XXXXXXXXXXX</small>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="active" name="active" checked>
                                <label class="form-check-label" for="active">Aktif</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" name="add_gallery_item" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Ekle
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Yeni Kategori Ekleme Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-folder-plus me-2"></i>Yeni Kategori Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="category_name" class="form-label">Kategori Adı</label>
                            <input type="text" class="form-control" id="category_name" name="category_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="category_description" class="form-label">Açıklama</label>
                            <textarea class="form-control" id="category_description" name="category_description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="display_order" class="form-label">Görüntüleme Sırası</label>
                            <input type="number" class="form-control" id="display_order" name="display_order" value="0" min="0">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" name="add_category" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Ekle
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Silme Onay Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Öğeyi Sil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Bu galeri öğesini silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.</p>
                    <form method="POST" id="deleteForm">
                        <input type="hidden" name="item_id" id="delete_item_id">
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                            <button type="submit" name="delete_gallery_item" class="btn btn-danger">
                                <i class="fas fa-trash me-1"></i>Sil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Görüntüleme Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="viewModalContent"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle with Cookie Support
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const topbar = document.querySelector('.topbar');
        const toggleBtn = document.querySelector('.toggle-sidebar');
        
        if (toggleBtn && sidebar && mainContent && topbar) {
            toggleBtn.addEventListener('click', function() {
                if (window.innerWidth <= 991.98) {
                    // Mobil cihazlarda sidebar'ı göster/gizle
                    sidebar.classList.toggle('show');
                } else {
                    // Desktop'ta collapse/expand
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');
                    topbar.classList.toggle('sidebar-collapsed');
                    
                    // Cookie'ye durumu kaydet
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    document.cookie = `sidebar_collapsed=${isCollapsed}; path=/; max-age=31536000`;
                }
            });
        }
        
        // Mobil cihazlarda sidebar dışına tıklandığında kapat
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 991.98 && sidebar && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
        
        // Pencere boyutu değiştiğinde sidebar durumunu kontrol et
        window.addEventListener('resize', function() {
            if (window.innerWidth > 991.98) {
                sidebar.classList.remove('show');
            }
        });
        
        // User Dropdown Toggle
        const userInfo = document.querySelector('.user-info');
        const userDropdown = document.querySelector('.user-dropdown');
        
        if (userInfo && userDropdown) {
            userInfo.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.classList.toggle('show');
            });
            
            document.addEventListener('click', function(e) {
                if (!userInfo.contains(e.target)) {
                    userDropdown.classList.remove('show');
                }
            });
        }

        // Video/Image Toggle
        document.getElementById('is_video').addEventListener('change', function() {
            const imageContainer = document.getElementById('imageUploadContainer');
            const videoContainer = document.getElementById('videoUrlContainer');
            
            if (this.checked) {
                imageContainer.style.display = 'none';
                videoContainer.style.display = 'block';
            } else {
                imageContainer.style.display = 'block';
                videoContainer.style.display = 'none';
            }
        });

        // Delete Item
        document.querySelectorAll('.delete-item').forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.getAttribute('data-id');
                document.getElementById('delete_item_id').value = itemId;
            });
        });

        // View Item
        document.querySelectorAll('.view-item').forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.getAttribute('data-id');
                
                // Find the gallery item
                const galleryItem = this.closest('.gallery-item');
                const title = galleryItem.querySelector('.gallery-item-title').textContent;
                const category = galleryItem.querySelector('.gallery-item-category').textContent.trim();
                const img = galleryItem.querySelector('.gallery-item-image img');
                const isVideo = galleryItem.querySelector('.video-badge') !== null;
                
                // Set modal title
                document.getElementById('viewModalTitle').innerHTML = '<i class="fas fa-eye me-2"></i>' + title;
                
                // Set modal content
                let content = '';
                if (isVideo) {
                    content = '<div class="text-center"><i class="fas fa-video fa-3x text-primary mb-3"></i><p>Video içeriği</p></div>';
                } else {
                    content = '<div class="text-center"><img src="' + img.src + '" class="img-fluid" style="max-height: 400px;"></div>';
                }
                content += '<hr><p><strong>Kategori:</strong> ' + category + '</p>';
                
                document.getElementById('viewModalContent').innerHTML = content;
                
                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('viewModal'));
                modal.show();
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>