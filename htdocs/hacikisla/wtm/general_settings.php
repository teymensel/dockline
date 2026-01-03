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

// Root konfigürasyon dosyasını dahil et
$rootConfig = require '../config.php';
$basePath = $rootConfig['base_path'] ?? '';

// Lisans bilgilerini çek
require_once __DIR__ . '/../includes/license.php';
$verifier = new LicenseVerifier($config['license_key'] ?? '');
$licenseInfo = $verifier->getLicenseInfo();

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
    $nickname = $row["username"];
    $create_ip = $row["create_ipadress"];
    $last_ip = $row["last_ipadress"];
    $email = $row["email"];
    $name = $row["name"];
    $surname = $row["surname"];
    $admin_role = $row["admin_role"];
    $profile_image = $row["profile_image"];
     $theme = isset($row["theme"]) ? $row["theme"] : "light"; // Get theme preference
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $email = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $profile_image = "/system/image/profile.jpg";
}

// site tablosundan verileri çek
$site_query = "SELECT * FROM site LIMIT 1";
$site_result = $conn->query($site_query);
$site = ($site_result && $site_result->num_rows > 0) ? $site_result->fetch_assoc() : [];

// social_media tablosundan verileri çek
$social_media_query = "SELECT * FROM social_media WHERE status = 1";
$socialMedia = $conn->query($social_media_query)->fetch_all(MYSQLI_ASSOC);

// navigation tablosundan verileri çek
$contact_query = "SELECT * FROM contact";
$contact = $conn->query($contact_query)->fetch_assoc();


//Gelişmiş Ayarlar
$developed_query = "SELECT * FROM developed";
$developed = $conn->query($developed_query)->fetch_assoc();

// navigation tablosundan verileri çek
$navigation_query = "SELECT * FROM navigation";
$navigationItems = $conn->query($navigation_query)->fetch_all(MYSQLI_ASSOC);

// quick_links tablosundan verileri çek
$quick_links_query = "SELECT * FROM quick_links";
$quickLinks = $conn->query($quick_links_query)->fetch_all(MYSQLI_ASSOC);

// announcement tablosundan verileri çek
$announcement_query = "SELECT * FROM announcement LIMIT 1";
$announcement = ($announcement_query = $conn->query($announcement_query)) ? $announcement_query->fetch_assoc() : [];

// president tablosundan verileri çek
$president_query = "SELECT * FROM president LIMIT 1";
$president = ($president_query = $conn->query($president_query)) ? $president_query->fetch_assoc() : [];

// whatsapp tablosundan verileri çek
$whatsapp_query = "SELECT * FROM whatsapp LIMIT 1";
$whatsapp = ($whatsapp_query = $conn->query($whatsapp_query)) ? $whatsapp_query->fetch_assoc() : [];


$primary_color = isset($settings['primary_color']) ? $settings['primary_color'] : '#000000';  // Varsayılan değer
$secondary_color = isset($settings['secondary_color']) ? $settings['secondary_color'] : '#FFFFFF';  // Varsayılan değer
$accent_color = isset($settings['accent_color']) ? $settings['accent_color'] : '#FF0000';  // Varsayılan renk
$home_layout = isset($settings['home_layout']) ? $settings['home_layout'] : 'default';  // Varsayılan düzen

// Form gönderildiğinde işlemleri yap
// Form gönderildiğinde işlemleri yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Genel Ayarlar
    if (isset($_POST["form_type"])) {
        $form_type = $_POST["form_type"];
        
        switch ($form_type) {
            case 'general':
                // Genel ayarları güncelle
                $siteName = $_POST["siteName"] ?? '';
                $metaTitle = $_POST["metaTitle"] ?? '';
                $metaDescription = $_POST["metaDescription"] ?? '';
                $metaKeywords = $_POST["metaKeywords"] ?? '';
                $copyrightText = $_POST["copyrightText"] ?? '';
                $enableRegistration = isset($_POST["enableRegistration"]) ? 1 : 0;
                $enableComments = isset($_POST["enableComments"]) ? 1 : 0;
                
                $sql = "UPDATE site SET 
                        title = ?,
                        meta_title = ?,
                        meta_description = ?,
                        keywords = ?,
                        copyright = ?,
                        registration_enabled = ?,
                        comments_enabled = ? 
                        WHERE id = 1";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssii", $siteName, $metaTitle, $metaDescription, $metaKeywords, $copyrightText, $enableRegistration, $enableComments);
                
                if ($stmt->execute()) {
                    // Önbelleği temizle
                    if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                    $_SESSION['success_message'] = "Genel ayarlar başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "Genel ayarlar güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'appearance':
                // Görünüm ayarlarını güncelle
                $primaryColor = $_POST["primaryColor"] ?? '#2c3e50';
                $secondaryColor = $_POST["secondaryColor"] ?? '#34495e';
                $accentColor = $_POST["accentColor"] ?? '#3498db';
                $homeLayout = $_POST["homeLayout"] ?? 'standard';
                $newsCount = $_POST["newsCount"] ?? 5;
                
                // Logo ve favicon yükleme işlemleri
                $logoPath = $site['logo'];
                $faviconPath = $site['favicon'];
                
                if (!empty($_FILES["siteLogo"]["name"])) {
                    $targetDir = $_SERVER['DOCUMENT_ROOT'] . (isset($basePath) ? $basePath : '') . '/uploads/';
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = basename($_FILES["siteLogo"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
                    
                    if (move_uploaded_file($_FILES["siteLogo"]["tmp_name"], $targetFilePath)) {
                        $logoPath = "/uploads/" . $fileName;
                    }
                }
                
                if (!empty($_FILES["siteFavicon"]["name"])) {
                    $targetDir = $_SERVER['DOCUMENT_ROOT'] . (isset($basePath) ? $basePath : '') . '/uploads/';
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = basename($_FILES["siteFavicon"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
                    
                    if (move_uploaded_file($_FILES["siteFavicon"]["tmp_name"], $targetFilePath)) {
                        $faviconPath = "/uploads/" . $fileName;
                    }
                }
                
                $sql = "UPDATE site SET 
                        primary_color = ?,
                        secondary_color = ?,
                        accent_color = ?,
                        home_layout = ?,
                        news_count = ?,
                        logo = ?,
                        favicon = ? 
                        WHERE id = 1";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssiss", $primaryColor, $secondaryColor, $accentColor, $homeLayout, $newsCount, $logoPath, $faviconPath);
                
                if ($stmt->execute()) {
                    // Önbelleği temizle
                    if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                    $_SESSION['success_message'] = "Görünüm ayarları başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "Görünüm ayarları güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'social':
                // Sosyal medya ayarlarını güncelle
                if (isset($_POST["socialUrl"])) {
                    foreach ($_POST["socialUrl"] as $id => $url) {
                        $status = isset($_POST["socialStatus"][$id]) ? 1 : 0;
                        
                        $sql = "UPDATE social_media SET 
                                url = ?,
                                status = ? 
                                WHERE id = ?";
                        
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("sii", $url, $status, $id);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
                
                // Yeni sosyal medya ekle
                if (!empty($_POST["newPlatform"]) && !empty($_POST["newPlatformUrl"])) {
                    $platform = $_POST["newPlatform"];
                    $url = $_POST["newPlatformUrl"];
                    
                    $sql = "INSERT INTO social_media (platform, url, status) VALUES (?, ?, 1)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $platform, $url);
                    $stmt->execute();
                    $stmt->close();
                }
                
                // Önbelleği temizle
                if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                $_SESSION['success_message'] = "Sosyal medya ayarları başarıyla güncellendi.";
                break;
                
            case 'contact':
                // İletişim ayarlarını güncelle
                $phone = $_POST["contactPhone"] ?? '';
                $email = $_POST["contactEmail"] ?? '';
                $address = $_POST["contactAddress"] ?? '';
                $formEmail = $_POST["contactFormEmail"] ?? '';
                $formSubject = $_POST["contactFormSubject"] ?? '';
                $enableCaptcha = isset($_POST["enableCaptcha"]) ? 1 : 0;
                $mapActivate = isset($_POST["mapActivate"]) ? 1 : 0;
                $map_iframe = $_POST["map_iframe"] ?? '';
                
                $sql = "UPDATE contact SET 
                        phone = ?,
                        email = ?,
                        address = ?,
                        form_email = ?,
                        form_subject = ?,
                        enable_captcha = ?,
                        map_activate = ?,
                        iframe = ? 
                        WHERE id = 1";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssiis", $phone, $email, $address, $formEmail, $formSubject, $enableCaptcha, $mapActivate, $map_iframe);
                
                if ($stmt->execute()) {
                    // Önbelleği temizle
                    if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                    $_SESSION['success_message'] = "İletişim ayarları başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "İletişim ayarları güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
                

                
            case 'whatsapp':
                // WhatsApp ayarlarını güncelle
                $whatsappNumber = $_POST["whatsappNumber"] ?? '';
                $whatsappMessage = $_POST["whatsappMessage"] ?? '';
                $enableWhatsapp = isset($_POST["enableWhatsapp"]) ? 1 : 0;
                
                // Check if record exists
                $check = $conn->query("SELECT id FROM whatsapp LIMIT 1");
                
                if ($check->num_rows > 0) {
                    $sql = "UPDATE whatsapp SET phone = ?, message = ?, activate = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssi", $whatsappNumber, $whatsappMessage, $enableWhatsapp);
                } else {
                    $sql = "INSERT INTO whatsapp (phone, message, activate) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssi", $whatsappNumber, $whatsappMessage, $enableWhatsapp);
                }
                
                if ($stmt->execute()) {
                    // Önbelleği temizle
                    if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                    $_SESSION['success_message'] = "WhatsApp ayarları başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "WhatsApp ayarları güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;

            case 'president':
                // Başkan ayarlarını güncelle
                $presidentName = $_POST['presidentName'] ?? '';
                $presidentTitle = $_POST['presidentTitle'] ?? '';
                $presidentMessage = $_POST['presidentMessage'] ?? '';
                $presidentBtn1Text = $_POST['presidentBtn1Text'] ?? '';
                $presidentBtn1Url = $_POST['presidentBtn1Url'] ?? '';
                $presidentBtn2Text = $_POST['presidentBtn2Text'] ?? '';
                $presidentBtn2Url = $_POST['presidentBtn2Url'] ?? '';
                $presidentActive = isset($_POST['enablePresident']) ? 1 : 0;
                
                // Resim yükleme işlemi
                $presidentImage = $president['image']; // Mevcut resim
                
                if (!empty($_FILES["presidentPhoto"]["name"])) {
                    $targetDir = $_SERVER['DOCUMENT_ROOT'] . (isset($basePath) ? $basePath : '') . '/uploads/';
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    
                    $fileName = basename($_FILES["presidentPhoto"]["name"]);
                    $targetFilePath = $targetDir . time() . '_' . $fileName;
                    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
                    
                    // Sadece belirli dosya türlerine izin ver
                    $allowTypes = array('jpg','png','jpeg','gif');
                    if(in_array(strtolower($fileType), $allowTypes)){
                        if(move_uploaded_file($_FILES["presidentPhoto"]["tmp_name"], $targetFilePath)){
                            // Yükleme başarılı, yol başına / ekle (absolute path için)
                            $presidentImage = "/uploads/" . time() . '_' . $fileName;
                        }
                    }
                }
                
                $sql = "UPDATE president SET name=?, title=?, message=?, btn_1_message=?, btn_1=?, btn_2_message=?, btn_2=?, image=?, active=? WHERE id=1";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssi", $presidentName, $presidentTitle, $presidentMessage, $presidentBtn1Text, $presidentBtn1Url, $presidentBtn2Text, $presidentBtn2Url, $presidentImage, $presidentActive);
                
                if ($stmt->execute()) {
                    // Önbelleği temizle
                    if (file_exists('../cache/index_data.json')) unlink('../cache/index_data.json');
                    $_SESSION['success_message'] = "Başkan ayarları başarıyla güncellendi.";
                } else {
                    $_SESSION['error_message'] = "Başkan ayarları güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
        }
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
    <link rel="icon" href="<?php echo $basePath . '/' . ltrim($site['favicon'] ?? 'icon.ico', '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath . '/' . ltrim($site['favicon'] ?? 'icon.ico', '/'); ?>" type="image/x-icon">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            /* Dark Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #e9ecef;
            --gray-dark: #ced4da;
            --gray-medium: #adb5bd;
            --gray-light: #2d3748;
            --text-color: #f8f9fa;
            --body-bg: #121212;
            --card-bg: #1e1e1e;
            --border-color: rgba(255,255,255,0.1);
            --input-bg: #2d3748;
            --input-color: #f8f9fa;
            --input-border: #4a5568;
            --table-header-bg: #2d3748;
            --table-header-color: #f8f9fa;
            --table-border: #4a5568;
            --dropdown-bg: #1e1e1e;
            --dropdown-hover: #2d3748;
            --btn-default-bg: #2d3748;
            --btn-default-color: #f8f9fa;
            <?php else: ?>
            /* Light Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #1f2937;
            --gray-dark: #374151;
            --gray-medium: #6b7280;
            --gray-light: #f3f4f6;
            --text-color: #111827;
            --body-bg: #f9fafb;
            --card-bg: #ffffff;
            --border-color: rgba(0,0,0,0.1);
            --input-bg: #ffffff;
            --input-color: #111827;
            --input-border: #d1d5db;
            --table-header-bg: #f3f4f6;
            --table-header-color: #111827;
            --table-border: #e5e7eb;
            --dropdown-bg: #ffffff;
            --dropdown-hover: #f3f4f6;
            --btn-default-bg: #f3f4f6;
            --btn-default-color: #111827;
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
            background: var(--dropdown-bg);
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
            border: 1px solid var(--border-color);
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
            color: var(--text-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .user-dropdown-item:hover {
            background: var(--dropdown-hover);
            color: var(--primary-color);
        }
        .user-dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
.main-content {
    margin-left: var(--sidebar-width);
    padding: 0 15px 25px; /* Üst padding'i tamamen kaldırdım */
    padding-top: var(--topbar-height); /* Sadece topbar yüksekliği kadar padding */
    transition: all var(--transition-speed) ease;
    min-height: 100vh;
    position: relative;
    z-index: 1;
    width: calc(100% - var(--sidebar-width));
}

.main-content.sidebar-collapsed {
    margin-left: var(--sidebar-collapsed-width);
    width: calc(100% - var(--sidebar-collapsed-width));
}

        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
            overflow: hidden;
            color: var(--text-color);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 20px;
            font-weight: 600;
            color: var(--text-color);
        }
        .card-body {padding: 20px;}
        .alert {
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            border: none;
        }
        .form-control, .form-select {
            background-color: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--input-color);
            border-radius: var(--border-radius);
            padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
            background-color: var(--input-bg);
            color: var(--input-color);
        }
        .input-group-text {
            background-color: var(--btn-default-bg);
            border: 1px solid var(--input-border);
            color: var(--btn-default-color);
        }
        .btn {
            border-radius: var(--border-radius);
            padding: 8px 16px;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        .btn-success:hover {
            background-color: #3db1dc;
            border-color: #3db1dc;
        }
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: #fff;
        }
        .btn-warning:hover {
            background-color: #e67e22;
            border-color: #e67e22;
            color: #fff;
        }
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
        }
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        .btn-outline-secondary {
            color: var(--text-color);
            border-color: var(--input-border);
        }
        .btn-outline-secondary:hover {
            background-color: var(--gray-light);
            color: var(--text-color);
            border-color: var(--input-border);
        }
        .btn-outline-danger {
            color: var(--danger-color);
            border-color: var(--danger-color);
        }
        .btn-outline-danger:hover {
            background-color: var(--danger-color);
            color: white;
        }
        .table {
            color: var(--text-color);
            border-color: var(--table-border);
        }
        .table-light {
            background-color: var(--table-header-bg);
            color: var(--table-header-color);
        }
        .table-hover tbody tr:hover {
            background-color: var(--gray-light);
        }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }
        .avatar-sm {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
        }
        .dropdown-divider {
            border-top: 1px solid var(--border-color);
        }
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin-bottom: 0;
        }
        .breadcrumb-item a {
            color: var(--primary-color);
            text-decoration: none;
        }
        .breadcrumb-item.active {
            color: var(--text-color);
        }
        .top-menu {display: flex; margin-left: 30px;}
        .menu-item {position: relative; margin-right: 10px;}
        .menu-link {
            color: var(--text-color);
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
            background: var(--dropdown-bg);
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
            border: 1px solid var(--border-color);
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
            color: var(--text-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .dropdown-item:hover {
            background: var(--dropdown-hover);
            color: var(--primary-color);
        }
        .dropdown-divider {
            height: 1px;
            background: var(--border-color);
            margin: 5px 0;
        }
        .nav-menu a {
            text-decoration: none;
            color: inherit;
            display: block;
        }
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
            color: var(--text-color);
            transition: all var(--transition-speed) ease;
        }
        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
        }
        .password-strength-container {
            height: 5px;
            background-color: var(--gray-light);
            margin-top: 5px;
            border-radius: 3px;
            overflow: hidden;
        }
        .password-strength {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }
        .profile-image-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
        }
        .profile-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }
        .profile-image-edit {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .profile-image-edit:hover {
            background: var(--secondary-color);
        }
        .modal-content {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
        }
        .modal-header {
            border-bottom: 1px solid var(--border-color);
        }
        .modal-footer {
            border-top: 1px solid var(--border-color);
        }
        .close {
            color: var(--text-color);
        }
        .list-group-item {
            background-color: var(--card-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        .text-muted {
            color: var(--gray-medium) !important;
        }
        
        /* Responsive tasarım için iyileştirmeler */
        @media (max-width: 1200px) {
            .search-bar {display: none;}
        }
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%); 
                z-index: 1050; /* Z-index artırıldı */
            }
            .sidebar.active {
                transform: translateX(0);
                box-shadow: 0 0 15px rgba(0,0,0,0.2);
            }
            .main-content {
                margin-left: 0 !important; /* !important ile override */
                width: 100%;
            }
            .topbar {
                left: 0 !important; /* !important ile override */
                width: 100%;
            }
            .top-menu {display: none;}
        }
        @media (max-width: 768px) {
            .dashboard-stats {grid-template-columns: 1fr;}
            .content-grid {grid-template-columns: 1fr;}
            .form-actions {
                flex-direction: column;
            }
            .form-actions .btn {
                width: 100%;
                margin-bottom: 10px;
            }
        }
        
        /* Top Menu Styles */
        .top-menu {
            display: flex;
            align-items: center;
            margin-left: 20px;
        }
        .menu-item {
            position: relative;
            margin-right: 10px;
        }
        .menu-link {
            color: var(--text-color);
            text-decoration: none;
            padding: 8px 15px;
            display: flex;
            align-items: center;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        .menu-link:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .menu-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--dropdown-bg);
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        .menu-item:hover .menu-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        /* Navbar Item Styles */
        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
.settings-container {
    padding: 15px 15px 25px; /* Üst boşluk az */
    margin-top: 0; /* Üstten margin yok */
    margin-left: 0;
    width: 100%;
}
        
        .settings-container.sidebar-collapsed {
            margin-left: var(--sidebar-collapsed-width);
        }
        
.settings-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px; /* 25px yerine 15px */
}
        
        .settings-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .settings-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Tabs Styling */
        .settings-tabs {
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .settings-tabs .nav-link {
            color: var(--text-color);
            font-weight: 500;
            transition: color 0.3s ease;
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-bottom: none;
            margin-right: 5px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        
        .settings-tabs .nav-link:hover {
            color: var(--primary-color);
            background-color: var(--gray-light);
        }
        
        .settings-tabs .nav-link.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        /* Section Styling */
        .settings-section {
            background-color: var(--card-bg);
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid var(--border-color);
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-color);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        /* Form Actions */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* File Upload Containers */
        .file-upload-container {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .file-upload-preview {
            width: 100px;
            height: 100px;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .file-upload-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .file-upload-controls {
            flex: 1;
        }
        
        /* Color Picker Groups */
        .color-picker-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .color-preview-container {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .color-preview-item {
            flex: 1;
            height: 60px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 500;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        
        /* Social Media List */
        .social-media-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        /* Map Container */
        .map-container {
            margin-top: 2rem;
            border-radius: 10px;
            overflow: hidden;
            height: 300px;
        }
        
        /* WhatsApp Button Preview */
        .whatsapp-button-preview {
            margin-top: 10px;
        }
        
        .whatsapp-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #25D366;
            color: white;
            padding: 10px 15px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .whatsapp-button:hover {
            background-color: #128C7E;
            color: white;
        }
        
        /* Table Responsiveness */
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }
        
        /* Icon Preview in Input Groups */
        .icon-preview {
            min-width: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Sortable Handles */
        .handle {
            cursor: move;
        }
        
        /* Code Editor */
        .code-editor {
            font-family: 'Fira Code', 'Courier New', monospace;
            background-color: var(--input-bg);
            color: var(--input-color);
            padding: 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
/* Responsive düzenlemeler */
@media (max-width: 992px) {
    .main-content, .main-content.sidebar-collapsed {
        margin-left: 0 !important;
        width: 100%;
        padding-top: calc(var(--topbar-height) + 10px);
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .settings-container {
        padding: 80px 15px 20px; /* Üst padding azaltıldı */
    }
}

            
            .settings-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .settings-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .settings-tabs .nav-link {
                padding: 8px 12px;
                font-size: 0.9rem;
            }
        }
        
        /* Responsive adjustments for settings tabs */
        @media (max-width: 768px) {
            .settings-tabs .nav {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 5px;
            }
            
            .settings-tabs .nav-link {
                white-space: nowrap;
            }
            
            .file-upload-container {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .color-preview-container {
                flex-direction: column;
            }
            
            .color-preview-item {
                height: 40px;
            }
        }
        
        /* Tema geçişi için düzgün stil değişimleri */
        body {
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }
        
        .card, .dropdown-menu, .modal-content, .settings-section {
            transition: background-color var(--transition-speed), border-color var(--transition-speed);
        }
        
        .form-control, .form-select, .input-group-text {
            transition: background-color var(--transition-speed), border-color var(--transition-speed), color var(--transition-speed);
        }
        
        /* İkon picker modal stil */
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .icon-item {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 50px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid var(--border-color);
        }
        
        .icon-item:hover, .icon-item.selected {
            background-color: var(--primary-color);
            color: white;
        }
        
        /* Kesiyor isek temayı düzeltmek için eklendi */
        @media (min-width: 993px) {
            body.sidebar-active .main-content {
                margin-left: var(--sidebar-width);
            }
            
            body.sidebar-collapsed .main-content {
                margin-left: var(--sidebar-collapsed-width);
            }
            
            body.sidebar-active .topbar {
                left: var(--sidebar-width);
            }
            
            body.sidebar-collapsed .topbar {
                left: var(--sidebar-collapsed-width);
            }
            
            body.sidebar-active .settings-container {
                margin-left: var(--sidebar-width);
            }
            
            body.sidebar-collapsed .settings-container {
                margin-left: var(--sidebar-collapsed-width);
            }
        }
        
        /* Tema için başlık ve içerik renkleri düzeltmesi */
        .dark-theme .section-title,
        .dark-theme .settings-title,
        .dark-theme .card-header,
        .dark-theme .modal-title {
            color: var(--text-color);
        }
        
        .dark-theme .form-label {
            color: var(--text-color);
        }
        
        .dark-theme .text-dark {
            color: var(--text-color) !important;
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
    
    <!-- Top Menu -->
    <div class="top-menu">
        <?php foreach ($topMenuConfig['items'] as $item): ?>
            <div class="menu-item <?php echo $item['hasDropdown'] ? 'dropdown' : ''; ?>">
                <a href="<?php echo $item['hasDropdown'] ? '#' : htmlspecialchars($item['url']); ?>" class="menu-link">
                    <?php echo htmlspecialchars($item['text']); ?>
                    <?php if($item['hasDropdown']): ?>
                        <i class="fas fa-chevron-down ms-1"></i>
                    <?php endif; ?>
                </a>
                
                <?php if($item['hasDropdown']): ?>
                    <div class="menu-dropdown">
                        <?php foreach ($item['dropdownItems'] as $dropdownItem): ?>
                            <?php if(isset($dropdownItem['isDivider']) && $dropdownItem['isDivider']): ?>
                                <div class="dropdown-divider"></div>
                            <?php else: ?>
                                <a href="<?php echo htmlspecialchars($dropdownItem['url']); ?>" class="dropdown-item">
                                    <i class="<?php echo htmlspecialchars($dropdownItem['icon']); ?>"></i> 
                                    <?php echo htmlspecialchars($dropdownItem['text']); ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Theme Toggle Button -->
    <div class="theme-toggle" id="themeToggle">
        <i class="fas <?php echo $theme === 'dark' ? 'fa-sun' : 'fa-moon'; ?>"></i>
    </div>
    
    <!-- User Info -->
    <div class="user-info">
        <div class="user-info-content">
            <img src="<?php echo htmlspecialchars($userMenuConfig['profileImage']); ?>" alt="User">
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($userMenuConfig['name']); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($userMenuConfig['role']); ?></div>
            </div>
            <i class="fas fa-chevron-down ms-2"></i>
        </div>
        
        <div class="user-dropdown">
            <?php foreach ($userMenuConfig['dropdownItems'] as $item): ?>
                <?php if(isset($item['isDivider']) && $item['isDivider']): ?>
                    <div class="dropdown-divider"></div>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($item['url']); ?>" class="user-dropdown-item <?php echo isset($item['class']) ? htmlspecialchars($item['class']) : ''; ?>">
                        <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>
                        <?php echo htmlspecialchars($item['text']); ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Main Content - Settings -->
<div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
    <div class="settings-container">
        <!-- Header Section -->
        <div class="settings-header">
            <h1 class="settings-title">
                <i class="fas fa-cog me-2"></i>Site Yapılandırma
            </h1>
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
        
        <!-- Main Settings Card -->
        <div class="settings-card">
            <!-- Tab Navigation -->
            <nav class="settings-tabs">
                <div class="nav nav-tabs" id="settingsTabs" role="tablist">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                        <i class="fas fa-sliders-h me-2"></i> Genel
                    </button>
                    <button class="nav-link" id="appearance-tab" data-bs-toggle="tab" data-bs-target="#appearance" type="button" role="tab">
                        <i class="fas fa-palette me-2"></i> Görünüm
                    </button>
                    <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab">
                        <i class="fas fa-share-alt me-2"></i> Sosyal Medya
                    </button>
                    <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                        <i class="fas fa-phone me-2"></i> İletişim
                    </button>
                    <button class="nav-link" id="navigation-tab" data-bs-toggle="tab" data-bs-target="#navigation" type="button" role="tab">
                        <i class="fas fa-bars me-2"></i> Navigasyon
                    </button>
                    <button class="nav-link" id="announcement-tab" data-bs-toggle="tab" data-bs-target="#announcement" type="button" role="tab">
                        <i class="fas fa-bullhorn me-2"></i> Duyurular
                    </button>
                    <button class="nav-link" id="president-tab" data-bs-toggle="tab" data-bs-target="#president" type="button" role="tab">
                        <i class="fas fa-user-tie me-2"></i> Başkan
                    </button>
                    <button class="nav-link" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp" type="button" role="tab">
                        <i class="fab fa-whatsapp me-2"></i> WhatsApp
                    </button>
                    <button class="nav-link" id="advanced-tab" data-bs-toggle="tab" data-bs-target="#advanced" type="button" role="tab">
                        <i class="fas fa-code me-2"></i> Gelişmiş
                    </button>
                    <button class="nav-link" id="license-tab" data-bs-toggle="tab" data-bs-target="#license" type="button" role="tab">
                        <i class="fas fa-id-card me-2"></i> Lisans
                    </button>
                </div>
            </nav>
            
            <!-- Tab Content -->
            <div class="tab-content p-3" id="settingsTabContent">
                <!-- General Settings -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <form method="post" class="needs-validation" novalidate>
                        <input type="hidden" name="form_type" value="general">
                        <div class="settings-section">
                            <h5 class="section-title">Temel Ayarlar</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="siteName" class="form-label">Site Adı <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="siteName" name="siteName" value="<?php echo htmlspecialchars($site['title']); ?>" required>
                                    <div class="invalid-feedback">Site adı zorunludur.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="siteTagline" class="form-label">Site Sloganı</label>
                                    <input type="text" class="form-control" id="siteTagline" name="siteTagline" value="Hacıkışla Köyü Derneği">
                                </div>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h5 class="section-title">SEO Ayarları</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="metaTitle" class="form-label">Meta Başlık <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="metaTitle" name="metaTitle" value="<?php echo htmlspecialchars($site['meta_title']); ?>" required>
                                    <small class="form-text text-muted">Google aramalarda görünecek başlık.</small>
                                    <div class="invalid-feedback">Meta başlık zorunludur.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="metaDescription" class="form-label">Meta Açıklama <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="metaDescription" name="metaDescription" rows="2" required><?php echo htmlspecialchars($site['meta_description']); ?></textarea>
                                    <small class="form-text text-muted">Google aramalarda görünecek açıklama (en fazla 160 karakter).</small>
                                    <div class="invalid-feedback">Meta açıklama zorunludur.</div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="metaKeywords" class="form-label">Meta Anahtar Kelimeler</label>
                                <input type="text" class="form-control" id="metaKeywords" name="metaKeywords" value="<?php echo htmlspecialchars($site['keywords']); ?>">
                                <small class="form-text text-muted">Anahtar kelimeleri virgülle ayırın (örn: Hacıkışla, dernek, köy geliştirme).</small>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h5 class="section-title">Diğer Ayarlar</h5>
                            <div class="mb-3">
                                <label for="copyrightText" class="form-label">Telif Hakkı Metni</label>
                                <input type="text" class="form-control" id="copyrightText" name="copyrightText" value="<?php echo htmlspecialchars($site['copyright']); ?>">
                                <small class="form-text text-muted">Site alt alanında görünecek telif hakkı metni.</small>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enableRegistration" name="enableRegistration" <?php echo $site['registration_enabled'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="enableRegistration">Üye kayıtları açık</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="enableComments" name="enableComments" <?php echo $site['comments_enabled'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="enableComments">Yorumlar açık</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                            <button type="reset" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-undo me-1"></i> Sıfırla
                            </button>
                        </div>
                    </form>
                </div>

               <!-- Appearance Settings Tab -->
<div class="tab-pane fade" id="appearance" role="tabpanel" aria-labelledby="appearance-tab">
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_type" value="appearance">
        <div class="settings-section">
            <div class="settings-title">Görseller</div>
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Site Logosu</label>
                    <div class="input-group mb-3">
                        <input type="file" class="form-control" id="siteLogo" name="siteLogo" accept="image/*">
                    </div>
                    <div class="d-flex align-items-center mt-2">
                        <div class="image-preview border rounded p-2">
                            <img src="<?php echo $basePath . '/' . ltrim($site['logo'], '/'); ?>" alt="Mevcut Logo" class="img-fluid" style="max-height: 60px;">
                        </div>
                        <span class="ms-3 text-muted">Mevcut logo</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Site Favicon</label>
                    <div class="input-group mb-3">
                        <input type="file" class="form-control" id="siteFavicon" name="siteFavicon" accept="image/x-icon,image/png">
                    </div>
                    <div class="d-flex align-items-center mt-2">
                        <div class="image-preview border rounded p-2">
                            <img src="<?php echo $basePath . '/' . ltrim($site['favicon'], '/'); ?>" alt="Mevcut Favicon" class="img-fluid" style="max-height: 32px;">
                        </div>
                        <span class="ms-3 text-muted">Mevcut favicon (.ico veya .png)</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="settings-section">
            <div class="settings-title">Renk Şeması</div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="primaryColor" class="form-label">Ana Renk</label>
                    <div class="input-group">
                        <input type="color" class="form-control form-control-color" id="primaryColorPicker" value="<?php echo $site['primary_color']; ?>" title="Ana rengi seçin">
                        <input type="text" class="form-control" id="primaryColor" name="primaryColor" value="<?php echo $site['primary_color']; ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="secondaryColor" class="form-label">İkincil Renk</label>
                    <div class="input-group">
                        <input type="color" class="form-control form-control-color" id="secondaryColorPicker" value="<?php echo $site['secondary_color']; ?>" title="İkincil rengi seçin">
                        <input type="text" class="form-control" id="secondaryColor" name="secondaryColor" value="<?php echo $site['secondary_color']; ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="accentColor" class="form-label">Vurgu Rengi</label>
                    <div class="input-group">
                        <input type="color" class="form-control form-control-color" id="accentColorPicker" value="<?php echo $site['accent_color']; ?>" title="Vurgu rengini seçin">
                        <input type="text" class="form-control" id="accentColor" name="accentColor" value="<?php echo $site['accent_color']; ?>">
                    </div>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-12">
                    <div class="color-preview-container p-3 rounded">
                        <div class="color-preview-item" style="background-color: <?php echo $site['primary_color']; ?>;">
                            <span>Ana Renk</span>
                        </div>
                        <div class="color-preview-item" style="background-color: <?php echo $site['secondary_color']; ?>;">
                            <span>İkincil Renk</span>
                        </div>
                        <div class="color-preview-item" style="background-color: <?php echo $site['accent_color']; ?>;">
                            <span>Vurgu Rengi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="settings-section">
            <div class="settings-title">Ana Sayfa Görünümü</div>
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="homeLayout" class="form-label">Ana Sayfa Düzeni</label>
                    <select class="form-select" id="homeLayout" name="homeLayout">
                        <option value="standard" <?php echo $site['home_layout'] == 'standard' ? 'selected' : ''; ?>>Standart Düzen</option>
                        <option value="sidebar" <?php echo $site['home_layout'] == 'sidebar' ? 'selected' : ''; ?>>Kenar Çubuklu Düzen</option>
                        <option value="fullwidth" <?php echo $site['home_layout'] == 'fullwidth' ? 'selected' : ''; ?>>Tam Genişlik</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="newsCount" class="form-label">Ana Sayfada Gösterilecek Haber Sayısı</label>
                    <input type="number" class="form-control" id="newsCount" name="newsCount" value="<?php echo $site['news_count']; ?>" min="1" max="20">
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Kaydet
            </button>
            <button type="button" class="btn btn-info ms-2" id="previewChangesBtn">
                <i class="fas fa-eye me-1"></i> Değişiklikleri Görüntüle
            </button>
        </div>
    </form>
</div>


                
                <!-- Social Media Tab -->
                <div class="tab-pane fade" id="social" role="tabpanel" aria-labelledby="social-tab">
                    <form method="post"  class="social-media-form">
                        <input type="hidden" name="form_type" value="social">
                        
                        <div class="settings-section">
                            <div class="settings-title">Sosyal Medya Hesapları</div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enableSocialMedia" name="enableSocialMedia" checked>
                                    <label class="form-check-label" for="enableSocialMedia">Sosyal medya bağlantılarını aktif et</label>
                                </div>
                            </div>
                            
                            <div class="social-media-items">
                                <?php foreach($socialMedia as $social): ?>
                                <div class="social-media-item card mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-1 text-center">
                                                <i class="fab fa-<?php echo strtolower($social['platform']); ?> fa-2x"></i>
                                            </div>
                                            <div class="col-md-3">
                                                <label for="socialPlatform_<?php echo $social['id']; ?>" class="form-label">Platform</label>
                                                <input type="text" class="form-control" id="socialPlatform_<?php echo $social['id']; ?>" name="socialPlatform[<?php echo $social['id']; ?>]" value="<?php echo $social['platform']; ?>" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="socialUrl_<?php echo $social['id']; ?>" class="form-label">URL</label>
                                                <input type="url" class="form-control" id="socialUrl_<?php echo $social['id']; ?>" name="socialUrl[<?php echo $social['id']; ?>]" value="<?php echo $social['url']; ?>">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label d-block">Durum</label>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="socialStatus_<?php echo $social['id']; ?>" name="socialStatus[<?php echo $social['id']; ?>]" <?php echo $social['status'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="socialStatus_<?php echo $social['id']; ?>">Aktif</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="add-social-platform card mb-3">
                                <div class="card-body">
                                    <div class="settings-title mb-3">Yeni Sosyal Medya Ekle</div>
                                    <div class="row">
                                        <div class="col-md-5">
                                            <label for="newPlatform" class="form-label">Platform</label>
                                            <select class="form-select" id="newPlatform" name="newPlatform">
                                                <option value="">Platform Seçin</option>
                                                <option value="LinkedIn">LinkedIn</option>
                                                <option value="Pinterest">Pinterest</option>
                                                <option value="Telegram">Telegram</option>
                                                <option value="TikTok">TikTok</option>
                                                <option value="Discord">Discord</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="newPlatformUrl" class="form-label">URL</label>
                                            <input type="url" class="form-control" id="newPlatformUrl" name="newPlatformUrl" placeholder="https://...">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label d-block">&nbsp;</label>
                                            <button type="button" class="btn btn-success w-100" id="addSocialBtn">
                                                <i class="fas fa-plus me-1"></i> Ekle
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
                
<!-- Contact Tab -->
<div class="tab-pane fade" id="contact" role="tabpanel" aria-labelledby="contact-tab">
    <form method="post" >
        <input type="hidden" name="form_type" value="contact">
        
        <div class="settings-section">
            <div class="settings-title">İletişim Bilgileri</div>
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="contactPhone" class="form-label">Telefon Numarası</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                        <input type="text" class="form-control" id="contactPhone" name="contactPhone" value="<?php echo htmlspecialchars($contact['phone']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="contactEmail" class="form-label">E-posta Adresi</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="contactEmail" name="contactEmail" value="<?php echo htmlspecialchars($contact['email']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="contactAddress" class="form-label">Adres</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                    <textarea class="form-control" id="contactAddress" name="contactAddress" rows="3"><?php echo htmlspecialchars($contact['address']); ?></textarea>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="map_iframe" class="form-label">Harita Iframe Kodu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-code"></i></span>
                    <textarea class="form-control" id="map_iframe" name="map_iframe" rows="3"><?php echo htmlspecialchars($contact['iframe']); ?></textarea>
                </div>
            </div>
            
            <?php if ( $contact['map_activate'] == 1): ?>
    <div class="map-container">
        <iframe 
            src="<?php echo htmlspecialchars($contact['iframe']); ?>"
            width="100%" 
            height="100%" 
            style="border:0;" 
            allowfullscreen="" 
            loading="lazy">
        </iframe>
    </div>
<?php endif; ?>

        </div>
        
        <div class="settings-section">
            <div class="settings-title">İletişim Formu Ayarları</div>
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="contactFormEmail" class="form-label">Form Bildirim E-postası</label>
                    <input type="email" class="form-control" id="contactFormEmail" name="contactFormEmail" value="<?php echo htmlspecialchars($contact['form_email']); ?>">
                    <div class="form-text">Form gönderimlerinin iletileceği e-posta adresi.</div>
                </div>
                <div class="col-md-6">
                    <label for="contactFormSubject" class="form-label">Varsayılan Konu</label>
                    <input type="text" class="form-control" id="contactFormSubject" name="contactFormSubject" value="<?php echo htmlspecialchars($contact['form_subject']); ?>">
                </div>
            </div>
            
<div class="row mb-3">
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="enableCaptcha" name="enableCaptcha" <?php echo $contact['enable_captcha'] ? 'checked' : ''; ?>>
            <label class="form-check-label" for="enableCaptcha">CAPTCHA koruması</label>
        </div>
        <div class="form-text">Spam gönderimlerini önlemek için CAPTCHA koruması kullanın.</div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="mapActivate" name="mapActivate" value="1" <?php echo $contact['map_activate'] == 1 ? 'checked' : ''; ?>>
            <label class="form-check-label" for="mapActivate">Harita Görünümü</label>
        </div>
        <div class="form-text">Haritanın gösterilip gösterilmeyeceğini seçin.</div>
    </div>
</div>

        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Kaydet
            </button>
        </div>
    </form>
</div>

                
                <!-- Navigation Tab -->
                <div class="tab-pane fade" id="navigation" role="tabpanel" aria-labelledby="navigation-tab">
                    <form method="post">
                        <input type="hidden" name="form_type" value="navigation">
                        
                        <div class="settings-section">
                            <div class="settings-title">Ana Menü Ayarları</div>
                            
                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">Mevcut Menü Öğeleri</h6>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-striped table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th width="5%">#</th>
                                                <th width="20%">Başlık</th>
                                                <th width="15%">İkon</th>
                                                <th width="30%">URL</th>
                                                <th width="15%">Durum</th>
                                                <th width="15%">İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sortableNavItems">
                                            <?php foreach($navigationItems as $index => $item): ?>
                                            <tr data-id="<?php echo $item['id']; ?>">
<td>
                                                    <i class="fas fa-grip-vertical handle text-muted"></i>
                                                </td>
                                                <td>
                                                    <input type="hidden" name="menuId[]" value="<?php echo $item['id']; ?>">
                                                    <input type="text" class="form-control form-control-sm" name="menuTitle[<?php echo $item['id']; ?>]" value="<?php echo $item['title']; ?>">
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text"><i class="<?php echo $item['icon']; ?>"></i></span>
                                                        <input type="text" class="form-control" name="menuIcon[<?php echo $item['id']; ?>]" value="<?php echo $item['icon']; ?>">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" name="menuUrl[<?php echo $item['id']; ?>]" value="<?php echo $item['url']; ?>">
                                                </td>
                                                <td>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="menuActive[<?php echo $item['id']; ?>]" <?php echo $item['active'] ? 'checked' : ''; ?>>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary editMenuItem" data-id="<?php echo $item['id']; ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger deleteMenuItem" data-id="<?php echo $item['id']; ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">Yeni Menü Öğesi Ekle</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <label for="newMenuTitle" class="form-label">Başlık</label>
                                            <input type="text" class="form-control" id="newMenuTitle" name="newMenuTitle" placeholder="Menü başlığı">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="newMenuIcon" class="form-label">İkon</label>
                                            <div class="input-group">
                                                <span class="input-group-text icon-preview"><i class="fas fa-star"></i></span>
                                                <input type="text" class="form-control" id="newMenuIcon" name="newMenuIcon" placeholder="fas fa-icon">
                                                <button class="btn btn-outline-secondary icon-picker-btn" type="button">
                                                    <i class="fas fa-icons"></i> Seç
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="newMenuUrl" class="form-label">URL</label>
                                            <input type="text" class="form-control" id="newMenuUrl" name="newMenuUrl" placeholder="örn: hakkimizda.php">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label d-block">&nbsp;</label>
                                            <button type="button" class="btn btn-success w-100" id="addMenuItemBtn">
                                                <i class="fas fa-plus me-1"></i> Ekle
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4 mb-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enableMobileMenu" name="enableMobileMenu" checked>
                                    <label class="form-check-label" for="enableMobileMenu">Mobil menüyü aktif et</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <div class="settings-title">Hızlı Bağlantılar</div>
                            
                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">Mevcut Hızlı Bağlantılar</h6>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-striped table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th width="5%">#</th>
                                                <th width="30%">Başlık</th>
                                                <th width="15%">İkon</th>
                                                <th width="35%">URL</th>
                                                <th width="15%">İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sortableQuickLinks">
                                            <?php foreach($quickLinks as $index => $link): ?>
                                            <tr data-id="<?php echo $link['id']; ?>">
                                                <td>
                                                    <i class="fas fa-grip-vertical handle text-muted"></i>
                                                </td>
                                                <td>
                                                    <input type="hidden" name="linkId[]" value="<?php echo $link['id']; ?>">
                                                    <input type="text" class="form-control form-control-sm" name="linkTitle[<?php echo $link['id']; ?>]" value="<?php echo $link['title']; ?>">
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text"><i class="<?php echo $link['icon']; ?>"></i></span>
                                                        <input type="text" class="form-control" name="linkIcon[<?php echo $link['id']; ?>]" value="<?php echo $link['icon']; ?>">
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" name="linkUrl[<?php echo $link['id']; ?>]" value="<?php echo $link['url']; ?>">
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary editQuickLink" data-id="<?php echo $link['id']; ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger deleteQuickLink" data-id="<?php echo $link['id']; ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">Yeni Hızlı Bağlantı Ekle</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="newLinkTitle" class="form-label">Başlık</label>
                                            <input type="text" class="form-control" id="newLinkTitle" name="newLinkTitle" placeholder="Bağlantı başlığı">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="newLinkIcon" class="form-label">İkon</label>
                                            <div class="input-group">
                                                <span class="input-group-text icon-preview"><i class="fas fa-link"></i></span>
                                                <input type="text" class="form-control" id="newLinkIcon" name="newLinkIcon" placeholder="fas fa-icon">
                                                <button class="btn btn-outline-secondary icon-picker-btn" type="button">
                                                    <i class="fas fa-icons"></i> Seç
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="newLinkUrl" class="form-label">URL</label>
                                            <input type="text" class="form-control" id="newLinkUrl" name="newLinkUrl" placeholder="örn: bagis.php">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label d-block">&nbsp;</label>
                                            <button type="button" class="btn btn-success w-100" id="addQuickLinkBtn">
                                                <i class="fas fa-plus me-1"></i> Ekle
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Announcement Tab -->
                <div class="tab-pane fade" id="announcement" role="tabpanel" aria-labelledby="announcement-tab">
                    <form method="post">
                        <input type="hidden" name="form_type" value="announcement">
                        
                        <div class="settings-section">
                            <div class="settings-title">Duyuru Ayarları</div>
                            
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enableAnnouncement" name="enableAnnouncement" <?php echo $announcement['active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enableAnnouncement">Duyuru bandını göster</label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="announcementText" class="form-label">Duyuru Metni</label>
                                <textarea class="form-control" id="announcementText" name="announcementText" rows="3"><?php echo $announcement['message']; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Duyuru Stili</label>
                                <div class="announcement-style-options">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="announcementStyle" id="styleInfo" value="info" checked>
                                        <label class="form-check-label" for="styleInfo">
                                            <span class="badge bg-info">Bilgi</span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="announcementStyle" id="styleWarning" value="warning">
                                        <label class="form-check-label" for="styleWarning">
                                            <span class="badge bg-warning">Uyarı</span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="announcementStyle" id="styleDanger" value="danger">
                                        <label class="form-check-label" for="styleDanger">
                                            <span class="badge bg-danger">Önemli</span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="announcementStyle" id="styleSuccess" value="success">
                                        <label class="form-check-label" for="styleSuccess">
                                            <span class="badge bg-success">Başarılı</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="announcementStartDate" class="form-label">Başlangıç Tarihi</label>
                                    <input type="date" class="form-control" id="announcementStartDate" name="announcementStartDate" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="announcementEndDate" class="form-label">Bitiş Tarihi</label>
                                    <input type="date" class="form-control" id="announcementEndDate" name="announcementEndDate" value="<?php echo date('Y-m-d', strtotime('+1 week')); ?>">
                                </div>
                            </div>
                            
                            <div class="announcement-preview p-3 mb-4 rounded">
                                <div class="alert alert-info alert-dismissible fade show mb-0" role="alert">
                                    <i class="fas fa-bullhorn me-2"></i>
                                    <span id="previewAnnouncementText"><?php echo $announcement['message']; ?></span>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- President Tab -->
                <div class="tab-pane fade" id="president" role="tabpanel" aria-labelledby="president-tab">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_type" value="president">
                        
                        <div class="settings-section">
                            <div class="settings-title">Başkan Mesajı</div>
                            
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enablePresident" name="enablePresident" <?php echo ($president['active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enablePresident">Başkan bölümünü ana sayfada göster</label>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="presidentName" class="form-label">Başkan Adı</label>
                                    <input type="text" class="form-control" id="presidentName" name="presidentName" value="<?php echo $president['name']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="presidentTitle" class="form-label">Başkan Unvanı</label>
                                    <input type="text" class="form-control" id="presidentTitle" name="presidentTitle" value="<?php echo $president['title']; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="presidentMessage" class="form-label">Başkan Mesajı</label>
                                <textarea class="form-control" id="presidentMessage" name="presidentMessage" rows="5"><?php echo $president['message']; ?></textarea>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="presidentPhoto" class="form-label">Başkan Fotoğrafı</label>
                                    <input type="file" class="form-control" id="presidentPhoto" name="presidentPhoto" accept="image/*">
                                    <div class="form-text">Önerilen boyut: 300x400 piksel</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Mevcut Fotoğraf</label>
                                    <div class="president-photo-preview border rounded p-2 text-center">
                                        <img src="<?php echo $basePath . $president['image']; ?>" alt="Başkan" class="img-fluid" style="max-height: 150px;">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="presidentBtn1Text" class="form-label">Buton1 Metni</label>
                                    <input type="text" class="form-control" id="presidentBtn1Text" name="presidentBtn1Text" value="<?php echo $president['btn_1_message']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="presidentBtn1Url" class="form-label">Buton1 URL</label>
                                    <input type="text" class="form-control" id="presidentBtn1Url" name="presidentBtn1Url" value="<?php echo $president['btn_1']; ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="presidentBtn2Text" class="form-label">Buton2 Metni</label>
                                    <input type="text" class="form-control" id="presidentBtn2Text" name="presidentBtn2Text" value="<?php echo $president['btn_2_message']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="presidentBtn2Url" class="form-label">Buton2 URL</label>
                                    <input type="text" class="form-control" id="presidentBtn2Url" name="presidentBtn2Url" value="<?php echo $president['btn_2']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- WhatsApp Tab -->
                <div class="tab-pane fade" id="whatsapp" role="tabpanel" aria-labelledby="whatsapp-tab">
                    <form method="post">
                        <input type="hidden" name="form_type" value="whatsapp">
                        
                        <div class="settings-section">
                            <div class="settings-title">WhatsApp Destek</div>
                            
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enableWhatsapp" name="enableWhatsapp" <?php echo ($whatsapp['activate'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enableWhatsapp">WhatsApp destek butonunu göster</label>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="whatsappNumber" class="form-label">WhatsApp Numarası</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-whatsapp"></i></span>
                                        <input type="text" class="form-control" id="whatsappNumber" name="whatsappNumber" value="<?php echo $whatsapp['phone'] ?? ''; ?>" placeholder="905XXXXXXXXX">
                                    </div>
                                    <div class="form-text">Ülke kodu ile birlikte, başında 0 olmadan yazın (örn: 905551234567)</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="whatsappMessage" class="form-label">Ön Tanımlı Mesaj</label>
                                    <input type="text" class="form-control" id="whatsappMessage" name="whatsappMessage" value="<?php echo $whatsapp['message'] ?? ''; ?>">
                                </div>
                            </div>
                            
                            <div class="whatsapp-preview p-3 mb-4 rounded border">
                                <p class="mb-2 text-muted">WhatsApp buton önizlemesi:</p>
                                <div class="whatsapp-button-preview">
                                    <a href="#" class="whatsapp-button">
                                        <i class="fab fa-whatsapp"></i> WhatsApp Destek
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
                
<!-- License Tab -->
<div class="tab-pane fade" id="license" role="tabpanel" aria-labelledby="license-tab">
    <div class="settings-section">
        <div class="settings-title d-flex justify-content-between align-items-center">
            <span>Lisans Bilgileri</span>
            <small class="text-muted" id="licenseLastUpdate">Otomatik güncelleniyor...</small>
        </div>
        
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Lisans Sahibi:</label>
            <div class="col-sm-9">
                <input type="text" class="form-control" id="licenseOwner" value="<?php echo htmlspecialchars($licenseInfo['data']['owner'] ?? 'Bilinmiyor'); ?>" readonly>
            </div>
        </div>
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Alan Adı:</label>
            <div class="col-sm-9">
                <input type="text" class="form-control" id="licenseDomain" value="<?php echo htmlspecialchars($licenseInfo['domain'] ?? $_SERVER['HTTP_HOST']); ?>" readonly>
            </div>
        </div>
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Lisans Anahtarı:</label>
            <div class="col-sm-9">
                <input type="text" class="form-control" id="licenseKey" value="<?php echo htmlspecialchars($licenseInfo['license_key_masked'] ?? '****-****-****-****'); ?>" readonly>
            </div>
        </div>
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Son Kontrol:</label>
            <div class="col-sm-9">
                <?php
                    $lastCheckFormatted = '-';
                    if (isset($licenseInfo['last_check'])) {
                        try {
                            $date = new DateTime("@" . $licenseInfo['last_check']);
                            $date->setTimezone(new DateTimeZone('Europe/Istanbul'));
                            $lastCheckFormatted = $date->format('d.m.Y H:i:s');
                        } catch (Exception $e) {
                            $lastCheckFormatted = $licenseInfo['last_check_formatted'] ?? '-';
                        }
                    } else {
                        $lastCheckFormatted = $licenseInfo['last_check_formatted'] ?? '-';
                    }
                ?>
                <input type="text" class="form-control" id="licenseLastCheck" value="<?php echo htmlspecialchars($lastCheckFormatted); ?>" readonly>
            </div>
        </div>
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Bitiş Tarihi:</label>
            <div class="col-sm-9">
                <div class="input-group">
                    <input type="text" class="form-control" id="licenseExpiry" value="<?php echo htmlspecialchars($licenseInfo['data']['expire_date'] ?? 'Süresiz'); ?>" readonly>
                    <span class="input-group-text" id="daysLeftBadge">
                        <?php
                            $days = $licenseInfo['data']['days_left'] ?? null;
                            echo ($days !== null) ? "$days Gün Kaldı" : '-';
                        ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="row mb-3">
            <label class="col-sm-3 col-form-label">Durum:</label>
            <div class="col-sm-9" id="licenseStatusContainer">
                <?php if(($licenseInfo['status'] ?? '') === 'success'): ?>
                    <span class="badge bg-success">Aktif</span>
                <?php else: ?>
                    <span class="badge bg-danger">Pasif / Hata</span>
                    <small class="text-danger ms-2"><?php echo htmlspecialchars($licenseInfo['error_reason'] ?? ''); ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Tab -->
<div class="tab-pane fade" id="advanced" role="tabpanel" aria-labelledby="advanced-tab">
    <form method="post"">
        <input type="hidden" name="form_type" value="advanced">
        
        <div class="settings-section">
            <div class="settings-title">Gelişmiş Ayarlar</div>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Bu bölümdeki ayarları değiştirmek site performansını etkileyebilir. Yalnızca ne yaptığınızı biliyorsanız değişiklik yapın.
            </div>
            
            <div class="mb-3">
                <label for="customCss" class="form-label">Özel CSS</label>
                <textarea class="form-control code-editor" id="customCss" name="customCss" rows="6" placeholder="/* Özel CSS kodlarınızı buraya yazın */"><?php echo htmlspecialchars(trim($developed['custom_css'] ?? '/* Özel CSS kodlarınızı buraya yazın */')); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label for="customJs" class="form-label">Özel JavaScript</label>
                <textarea class="form-control code-editor" id="customJs" name="customJs" rows="6" placeholder="// Özel JavaScript kodlarınızı buraya yazın"><?php echo htmlspecialchars(trim($developed['custom_js'] ?? '// Özel JavaScript kodlarınızı buraya yazın')); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label for="headerCode" class="form-label">Header Kodu</label>
                <textarea class="form-control code-editor" id="headerCode" name="headerCode" rows="4" placeholder="<!-- Head bölümüne eklenecek kodlar -->"><?php echo htmlspecialchars(trim($developed['header_code'] ?? '<!-- Head bölümüne eklenecek kodlar -->')); ?></textarea>
                <div class="form-text">&lt;head&gt; etiketleri arasına eklenecek kodlar (Analytics, Meta Tags, vb.)</div>
            </div>
            
            <div class="mb-3">
                <label for="footerCode" class="form-label">Footer Kodu</label>
                <textarea class="form-control code-editor" id="footerCode" name="footerCode" rows="4" placeholder="<!-- Body etiketinin sonuna eklenecek kodlar -->"><?php echo htmlspecialchars(trim($developed['footer_code'] ?? '<!-- Body etiketinin sonuna eklenecek kodlar -->')); ?></textarea>
                <div class="form-text">&lt;/body&gt; etiketinden önce eklenecek kodlar</div>
            </div>
            
            <div class="mb-3">
                <label for="robotsTxt" class="form-label">robots.txt İçeriği</label>
                <textarea class="form-control code-editor" id="robotsTxt" name="robotsTxt" rows="5"><?php echo htmlspecialchars(trim($developed['robots_txt'] ?? "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /system/\n\nSitemap: https://hacikisladernegi.org/sitemap.xml")); ?></textarea>
            </div>
            
            <hr class="my-4">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="cacheTimeout" class="form-label">Önbellek Süresi (dakika)</label>
                    <input type="number" class="form-control" id="cacheTimeout" name="cacheTimeout" value="<?php echo htmlspecialchars($developed['cache_time'] ?? 60); ?>" min="0">
                </div>
                <div class="col-md-6">
                    <label for="debugMode" class="form-label">Hata Ayıklama Modu</label>
                    <select class="form-select" id="debugMode" name="debugMode">
                        <option value="0" <?php echo ($developed['debug_mode'] ?? 0) == 0 ? 'selected' : ''; ?>>Kapalı (Production)</option>
                        <option value="1" <?php echo ($developed['debug_mode'] ?? 0) == 1 ? 'selected' : ''; ?>>Açık (Development)</option>
                    </select>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-12">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-warning" id="clearCacheBtn">
                            <i class="fas fa-broom me-1"></i> Önbelleği Temizle
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Kaydet
            </button>
        </div>
    </form>
</div>



    <!-- Settings Import Modal -->
    <div class="modal fade" id="importSettingsModal" tabindex="-1" aria-labelledby="importSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importSettingsModalLabel">Ayarları İçe Aktar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="settingsFile" class="form-label">Ayar Dosyası Seçin</label>
                            <input type="file" class="form-control" id="settingsFile" name="settingsFile" accept=".json">
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Yalnızca bu sistemden dışa aktarılmış .json dosyalarını yükleyebilirsiniz.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" class="btn btn-primary">İçe Aktar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<!-- Import Settings Modal -->
<div class="modal fade" id="importSettingsModal" tabindex="-1" aria-labelledby="importSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="importSettingsModalLabel">
                    <i class="fas fa-file-import me-2"></i> Ayarları İçe Aktar
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="importSettingsForm" method="post" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <!-- File Upload Section -->
                            <div class="file-upload-container border rounded p-4 text-center">
                                <div class="mb-3">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-primary"></i>
                                </div>
                                <h5>Dosya Seçin veya Sürükleyin</h5>
                                <p class="text-muted mb-4">.json formatında ayar dosyası yükleyin</p>
                                
                                <div class="file-input-wrapper mb-3">
                                    <input type="file" class="form-control d-none" id="settingsFile" name="settingsFile" accept=".json" required>
                                    <label for="settingsFile" class="btn btn-outline-primary">
                                        <i class="fas fa-folder-open me-2"></i> Dosya Seç
                                    </label>
                                    <div id="fileName" class="mt-2 small text-muted">Dosya seçilmedi</div>
                                </div>
                                
                                <div class="progress mb-3 d-none" id="uploadProgress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <!-- Import Options -->
                            <div class="import-options">
                                <h6 class="mb-3">İçe Aktarma Seçenekleri</h6>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="overwriteExisting" name="overwriteExisting" checked>
                                    <label class="form-check-label" for="overwriteExisting">
                                        Mevcut ayarların üzerine yaz
                                    </label>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="backupBeforeImport" name="backupBeforeImport" checked>
                                    <label class="form-check-label" for="backupBeforeImport">
                                        İçe aktarmadan önce yedek al
                                    </label>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Hangi Ayarları İçe Aktar?</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="importGeneral" name="importTypes[]" value="general" checked>
                                        <label class="form-check-label" for="importGeneral">Genel Ayarlar</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="importAppearance" name="importTypes[]" value="appearance" checked>
                                        <label class="form-check-label" for="importAppearance">Görünüm Ayarları</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="importSocial" name="importTypes[]" value="social" checked>
                                        <label class="form-check-label" for="importSocial">Sosyal Medya</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="importNavigation" name="importTypes[]" value="navigation" checked>
                                        <label class="form-check-label" for="importNavigation">Navigasyon</label>
                                    </div>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Dikkat:</strong> İçe aktarma işlemi geri alınamaz. Önce yedek almanız önerilir.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> İptal
                    </button>
                    <button type="submit" class="btn btn-primary" id="importButton">
                        <i class="fas fa-file-import me-1"></i> İçe Aktar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Icon Picker Modal -->
<div class="modal fade" id="iconPickerModal" tabindex="-1" aria-labelledby="iconPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="iconPickerModalLabel">İkon Seçici</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="iconSearch" placeholder="İkon ara...">
                </div>
                <div class="icon-grid">
                    <!-- Icons will be loaded here dynamically -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="selectIconBtn">Seç</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar Toggle
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const topbar = document.querySelector('.topbar');
        const settingsContainer = document.querySelector('.settings-container');
        
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            
            // Main content ve topbar'ı güncelle
            mainContent.classList.toggle('sidebar-collapsed');
            topbar.classList.toggle('sidebar-collapsed');
            
            if (settingsContainer) {
                settingsContainer.classList.toggle('sidebar-collapsed');
            }
            
            // Sidebar durumunu cookie'de sakla
            const isSidebarCollapsed = sidebar.classList.contains('collapsed');
            document.cookie = `sidebar_collapsed=${isSidebarCollapsed}; path=/; max-age=31536000`;
        });

        // Mobil menü için
        if (window.innerWidth <= 992) {
            document.querySelector('.toggle-sidebar').addEventListener('click', function() {
                sidebar.classList.toggle('active');
            });
            
            // Menü dışında bir yere tıklandığında mobilide sidebar'ı kapat
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 992) {
                    if (!sidebar.contains(e.target) && !document.querySelector('.toggle-sidebar').contains(e.target)) {
                        sidebar.classList.remove('active');
                    }
                }
            });
        }

        // User Dropdown Toggle
        const userInfo = document.querySelector('.user-info');
        const userDropdown = document.querySelector('.user-dropdown');
        
        userInfo.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function() {
            userDropdown.classList.remove('show');
        });
        
        // Navigation Active State
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                navItems.forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });
        
        // Theme Toggle Button
        document.getElementById('themeToggle').addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            // Send AJAX request to update theme
            fetch('update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `theme=${newTheme}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
        
        // Tabların aktif olması
        const triggerTabList = [].slice.call(document.querySelectorAll('#settingsTabs button'));
        triggerTabList.forEach(function (triggerEl) {
            const tabTrigger = new bootstrap.Tab(triggerEl);
            
            triggerEl.addEventListener('click', function (event) {
                event.preventDefault();
                tabTrigger.show();
            });
        });
        
        // Form validation
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
        
        // API Anahtarı oluşturma
        const generateApiKeyBtn = document.getElementById('generateApiKey');
        if (generateApiKeyBtn) {
            generateApiKeyBtn.addEventListener('click', function() {
                fetch('generate_api_key.php')
                    .then(response => response.json())
                    .then(data => {
                        document.getElementById('apiKey').value = data.apiKey;
                    });
            });
        }
        
        // Önbellek temizleme
        const clearCacheBtn = document.getElementById('clearCacheBtn');
        if (clearCacheBtn) {
            clearCacheBtn.addEventListener('click', function() {
                if (confirm('Önbelleği temizlemek istediğinizden emin misiniz?')) {
                    fetch('clear_cache.php')
                        .then(response => response.json())
                        .then(data => {
                            alert(data.message);
                        });
                }
            });
        }
                // Theme Toggle Button
        document.getElementById('themeToggle').addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            // Send AJAX request to update theme
            fetch('update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `theme=${newTheme}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
        
        // Sosyal medya ekle
        const addSocialBtn = document.getElementById('addSocialBtn');
        if (addSocialBtn) {
            addSocialBtn.addEventListener('click', function() {
                const platform = document.getElementById('newPlatform').value;
                const url = document.getElementById('newPlatformUrl').value;
                
                if (!platform || !url) {
                    alert('Lütfen platform ve URL girin.');
                    return;
                }
                
                fetch('add_social_media.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `platform=${encodeURIComponent(platform)}&url=${encodeURIComponent(url)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                });
            });
        }
    });

    // License Auto-Update Script
    document.addEventListener('DOMContentLoaded', function() {
        const updateLicenseInfo = () => {
            fetch('../check_license_status.php')
                .then(response => response.json())
                .then(data => {
                    if (data) {
                        // Update fields
                        if (document.getElementById('licenseOwner'))
                            document.getElementById('licenseOwner').value = data.data?.owner || 'Bilinmiyor';
                        
                        if (document.getElementById('licenseDomain'))
                            document.getElementById('licenseDomain').value = data.domain || '';
                            
                        if (document.getElementById('licenseKey'))
                            document.getElementById('licenseKey').value = data.license_key_masked || '';
                            
                        if (document.getElementById('licenseLastCheck')) {
                            if (data.last_check) {
                                // Convert timestamp to Istanbul time
                                const date = new Date(data.last_check * 1000);
                                const formatted = new Intl.DateTimeFormat('tr-TR', {
                                    year: 'numeric', month: '2-digit', day: '2-digit',
                                    hour: '2-digit', minute: '2-digit', second: '2-digit',
                                    timeZone: 'Europe/Istanbul'
                                }).format(date);
                                document.getElementById('licenseLastCheck').value = formatted;
                            } else {
                                document.getElementById('licenseLastCheck').value = data.last_check_formatted || '';
                            }
                        }
                            
                        if (document.getElementById('licenseExpiry')) {
                            document.getElementById('licenseExpiry').value = data.data?.expire_date || 'Süresiz';
                        }

                        if (document.getElementById('daysLeftBadge')) {
                            const days = data.data?.days_left;
                            const badge = document.getElementById('daysLeftBadge');
                            if (days !== undefined && days !== null) {
                                badge.textContent = `${days} Gün Kaldı`;
                                badge.className = days < 30 ? 'input-group-text bg-danger text-white' : 'input-group-text bg-success text-white';
                            } else {
                                badge.textContent = '-';
                                badge.className = 'input-group-text';
                            }
                        }
                        
                        // Status badge update
                        const statusContainer = document.getElementById('licenseStatusContainer');
                        if (statusContainer) {
                            if (data.status === 'success') {
                                statusContainer.innerHTML = '<span class="badge bg-success">Aktif</span>';
                            } else {
                                let error = data.error_reason || data.message || '';
                                statusContainer.innerHTML = `<span class="badge bg-danger">Pasif / Hata</span><small class="text-danger ms-2">${error}</small>`;
                            }
                        }

                        // Last update indicator
                        const lastUpdate = document.getElementById('licenseLastUpdate');
                        if (lastUpdate) {
                            const now = new Date();
                            lastUpdate.textContent = 'Son güncelleme: ' + now.toLocaleTimeString();
                        }
                    }
                })
                .catch(err => console.error('License check error:', err));
        };

        // Initial call after 5s (since PHP already loaded initial data)
        setInterval(updateLicenseInfo, 5000);
    });
</script>
</body>
</html>