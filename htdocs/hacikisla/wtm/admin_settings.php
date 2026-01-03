<?php
// Veritabanı bağlantısını include et
include('../database.php');
date_default_timezone_set('Europe/Istanbul');
// Oturum başlat
session_start();

// Kullanıcı giriş yapmamışsa giriş sayfasına yönlendir
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {  // Burada hata var!
    header("Location: login.php");
    exit;
}
// Konfigürasyon dosyasını dahil et
require_once('config.php');

// Mevcut sayfanın adını al (Menüde aktif class'ı için gerekli)
$currentPage = basename($_SERVER['PHP_SELF']);

// Kullanıcı adını session'dan al
if (isset($_SESSION["username"])) {
    $username = $_SESSION["username"];
} else {
    header("Location: login.php");
    exit;
}
// Kullanıcı bilgilerini veritabanından al
$sql = "SELECT * FROM admin_settings WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
// Veritabanından kullanıcı bilgilerini çek
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $nickname = $row["username"];
    $create_ip = $row["create_ipadress"];
    $last_ip = $row["last_ipadress"];
    $email = $row["email"];
    $name = $row["name"];
    $surname = $row["surname"];
    $admin_role = $row["admin_role"];
    $theme = isset($row["theme"]) ? $row["theme"] : "light"; // Get theme preference
    $profile_image = isset($row["profile_image"]) ? $row["profile_image"] : "default-avatar.png"; // Get profile image
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $email = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light"; // Default theme
    $profile_image = "default-avatar.png"; // Default profile image
}

// Form gönderildiğinde işlemleri yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["update_profile"])) {
        // Profil bilgilerini güncelle
        $new_name = $_POST["name"];
        $new_surname = $_POST["surname"];
        $new_email = $_POST["email"];
        
        // Profil resmi yükleme işlemi
        $profile_image_updated = false;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_image']['name'];
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($ext), $allowed)) {
                $new_filename = 'profile_' . $username . '_' . time() . '.' . $ext;
                $upload_dir = 'uploads/profiles/';
                
                // Dizin yoksa oluştur
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    $profile_image = $upload_path;
                    $profile_image_updated = true;
                }
            }
        }
        
        // Veritabanına güncelleme işlemi
        if ($profile_image_updated) {
            $stmt = $conn->prepare("UPDATE admin_settings SET name = ?, surname = ?, email = ?, profile_image = ? WHERE username = ?");
            $stmt->bind_param("sssss", $new_name, $new_surname, $new_email, $profile_image, $username);
        } else {
            $stmt = $conn->prepare("UPDATE admin_settings SET name = ?, surname = ?, email = ? WHERE username = ?");
            $stmt->bind_param("ssss", $new_name, $new_surname, $new_email, $username);
        }
        
        if ($stmt->execute()) {
            $success_message = "Profil bilgileriniz başarıyla güncellendi.";
            logSecurity($conn, $username, "Profil Güncelleme", "Ad: $new_name, Soyad: $new_surname");
        } else {
            $error_message = "Profil bilgileri güncellenirken bir hata oluştu.";
            logSecurity($conn, $username, "Profil Güncelleme Hatası", $conn->error, "failure");
        }
        $stmt->close();
    } elseif (isset($_POST["change_password"])) {
        // Şifre değiştirme işlemi
        $current_password = $_POST["current_password"];
        $new_password = $_POST["new_password"];
        $confirm_password = $_POST["confirm_password"];
        // Mevcut şifreyi doğrula
        if (password_verify($current_password, $row["password"])) {
            // Yeni şifreyi kontrol et
            if ($new_password == $confirm_password) {
                // Yeni şifreyi hashle
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin_settings SET password = ? WHERE username = ?");
                $stmt->bind_param("ss", $hashed_password, $username);
                if ($stmt->execute()) {
                    $success_message = "Şifreniz başarıyla güncellendi.";
                    logSecurity($conn, $username, "Şifre Değiştirme", "Kullanıcı şifresini değiştirdi.");
                } else {
                    $error_message = "Şifre güncellenirken bir hata oluştu.";
                    logSecurity($conn, $username, "Şifre Değiştirme Hatası", $conn->error, "failure");
                }
                $stmt->close();
            } else {
                $error_message = "Yeni şifreler eşleşmiyor.";
            }
        } else {
            $error_message = "Mevcut şifre yanlış.";
            logSecurity($conn, $username, "Şifre Değiştirme Denemesi", "Yanlış mevcut şifre", "warning");
        }
    } elseif (isset($_POST["add_admin"])) {
        // Yeni admin ekleme işlemi
        $new_username = $_POST["new_username"];
        $new_password = $_POST["new_password"];
        $new_email = $_POST["new_email"];
        $new_name = $_POST["new_name"];
        $new_surname = $_POST["new_surname"];
        $new_role = $_POST["new_role"];
        // Yeni şifreyi hashle
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin_settings (username, password, email, name, surname, admin_role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $new_username, $hashed_password, $new_email, $new_name, $new_surname, $new_role);
        if ($stmt->execute()) {
            $success_message = "Yeni admin başarıyla eklendi.";
            logSecurity($conn, $username, "Yeni Admin Ekleme", "Eklenen: $new_username ($new_role)");
        } else {
            $error_message = "Yeni admin eklenirken bir hata oluştu.";
            logSecurity($conn, $username, "Admin Ekleme Hatası", $conn->error, "failure");
        }
        $stmt->close();
    } elseif (isset($_POST["transfer_ownership"])) {
        // Site sahipliğini aktarma işlemi
        $new_owner = $_POST["new_owner"];
        // Mevcut admin rolünü güncelle
        $stmt = $conn->prepare("UPDATE admin_settings SET admin_role = 'staff' WHERE admin_role = 'system_admin'");
        $stmt->execute();
        $stmt->close();
        // Yeni admini system_admin yap
        $stmt = $conn->prepare("UPDATE admin_settings SET admin_role = 'system_admin' WHERE username = ?");
        $stmt->bind_param("s", $new_owner);
        if ($stmt->execute()) {
            $success_message = "Site sahipliği başarıyla aktarıldı.";
            logSecurity($conn, $username, "Sahiplik Aktarımı", "Yeni Sahip: $new_owner", "warning");
        } else {
            $error_message = "Site sahipliği aktarılırken bir hata oluştu.";
        }
        $stmt->close();
    } elseif (isset($_POST["update_theme"])) {
        // Tema güncelleme işlemi
        $new_theme = $_POST["theme"];
        // Veritabanına güncelleme işlemi
        $stmt = $conn->prepare("UPDATE admin_settings SET theme = ? WHERE username = ?");
        $stmt->bind_param("ss", $new_theme, $username);
        if ($stmt->execute()) {
            $theme = $new_theme;
            $success_message = "Tema başarıyla güncellendi.";
            // Sayfayı yenile
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error_message = "Tema güncellenirken bir hata oluştu.";
        }
        $stmt->close();
    } elseif (isset($_POST["delete_admin"])) {
        // Admin silme işlemi
        $admin_to_delete = $_POST["admin_id"];
        
        // Kendini silmeye çalışıyorsa engelle
        if ($admin_to_delete == $username) {
            $error_message = "Kendinizi silemezsiniz.";
        } 
        // System admin'i silmeye çalışıyorsa engelle
        elseif ($_POST["admin_role"] == "system_admin") {
            $error_message = "Sistem yöneticisini silemezsiniz.";
        }
        else {
            $stmt = $conn->prepare("DELETE FROM admin_settings WHERE username = ?");
            $stmt->bind_param("s", $admin_to_delete);
            if ($stmt->execute()) {
                $success_message = "Admin başarıyla silindi.";
                logSecurity($conn, $username, "Admin Silme", "Silinen: $admin_to_delete");
            } else {
                $error_message = "Admin silinirken bir hata oluştu.";
            }
            $stmt->close();
        }
    } elseif (isset($_POST["edit_admin"])) {
        // Admin düzenleme işlemi
        $admin_to_edit = $_POST["admin_id"];
        $edit_name = $_POST["edit_name"];
        $edit_surname = $_POST["edit_surname"];
        $edit_email = $_POST["edit_email"];
        $edit_role = $_POST["edit_role"];
        
        // System admin rolünü değiştirmeye çalışıyorsa engelle
        if ($_POST["current_role"] == "system_admin" && $edit_role != "system_admin") {
            $error_message = "Sistem yöneticisinin rolünü değiştiremezsiniz.";
        } else {
            $stmt = $conn->prepare("UPDATE admin_settings SET name = ?, surname = ?, email = ?, admin_role = ? WHERE username = ?");
            $stmt->bind_param("sssss", $edit_name, $edit_surname, $edit_email, $edit_role, $admin_to_edit);
            if ($stmt->execute()) {
                $success_message = "Admin bilgileri başarıyla güncellendi.";
                logSecurity($conn, $username, "Admin Düzenleme", "Düzenlenen: $admin_to_edit");
            } else {
                $error_message = "Admin bilgileri güncellenirken bir hata oluştu.";
            }
            $stmt->close();
        }
    } elseif (isset($_POST["generate_api_key"])) {
    // Güvenli bir API anahtarı oluştur
    $api_key = bin2hex(random_bytes(32)); // 64 karakterlik güvenli bir anahtar
    
    // Form verilerini al ve validasyon yap
    $description = !empty($_POST['description']) ? $_POST['description'] : 'No description';
    $expires_at = !empty($_POST['expires_at']) ? date('Y-m-d H:i:s', strtotime($_POST['expires_at'])) : null;
    $allowed_ips = !empty($_POST['allowed_ips']) ? implode("\n", array_map('trim', explode("\n", $_POST['allowed_ips']))) : null;
    
    // allowed_endpoints için özel işlem
    $allowed_endpoints = '*'; // Varsayılan değer
    if (isset($_POST['allowed_endpoints']) && is_array($_POST['allowed_endpoints'])) {
        $allowed_endpoints = implode(",", $_POST['allowed_endpoints']);
        // Boş array kontrolü
        if (empty($allowed_endpoints)) {
            $allowed_endpoints = '*';
        }
    }
    
    $rate_limit = isset($_POST['rate_limit']) ? intval($_POST['rate_limit']) : 1000;
    
    // Check limit
    $count_check = $conn->prepare("SELECT COUNT(DISTINCT api_key) as cnt FROM api_keys WHERE created_by = ?");
    $count_check->bind_param("s", $username);
    $count_check->execute();
    $current_count = $count_check->get_result()->fetch_assoc()['cnt'];
    
    if ($current_count >= 5) {
        $error_message = "Maksimum 5 API anahtarı limiti doldu. Yeni anahtar oluşturmak için mevcutlardan birini silmelisiniz.";
    } else {
        try {
            // Veritabanına ekle
            $stmt = $conn->prepare("INSERT INTO api_keys
                (api_key, created_by, description, expires_at, allowed_ips, allowed_endpoints, rate_limit)
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("ssssssi",
                $api_key,
                $username,
            $description,
            $expires_at,
            $allowed_ips,
            $allowed_endpoints,
            $rate_limit
        );
        
        if ($stmt->execute()) {
            $success_message = "Yeni API anahtarı başarıyla oluşturuldu!";
            logSecurity($conn, $username, "API Anahtarı Oluşturma", "Limit: $rate_limit");
        } else {
            $error_message = "API anahtarı oluşturulurken hata: " . $stmt->error;
        }
    } catch (mysqli_sql_exception $e) {
        $error_message = "Veritabanı hatası: " . $e->getMessage();
    } finally {
        if (isset($stmt)) {
            $stmt->close();
        }
    }
    }
}
}
// Ensure api_keys table exists and has AUTO_INCREMENT
try {
    // Create table if not exists
    $conn->query("CREATE TABLE IF NOT EXISTS api_keys (
        id INT AUTO_INCREMENT PRIMARY KEY,
        api_key VARCHAR(64) NOT NULL,
        created_by VARCHAR(50) NOT NULL,
        description TEXT,
        expires_at DATETIME NULL,
        allowed_ips TEXT,
        allowed_endpoints TEXT,
        rate_limit INT DEFAULT 1000,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Check if ID is auto_increment
    $check_ai = $conn->query("SHOW COLUMNS FROM api_keys WHERE Field = 'id' AND Extra LIKE '%auto_increment%'");
    if ($check_ai && $check_ai->num_rows == 0) {
        // Try to add AUTO_INCREMENT
        // We first drop PRIMARY KEY just in case it exists but is weird, then add it back with AI.
        // Actually, safer to just MODIFY.
        // If duplicates exist, this will fail. User said they cleaned it.
        @$conn->query("ALTER TABLE api_keys MODIFY id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
    }
} catch (Exception $e) {
    // Continue
}

// Check if api_key column exists in the admin_settings table
$check_column_sql = "SHOW COLUMNS FROM admin_settings LIKE 'api_key'";
$check_column_result = $conn->query($check_column_sql);

// If the column doesn't exist, try to create it
if ($check_column_result->num_rows == 0) {
    try {
        $create_column_sql = "ALTER TABLE admin_settings ADD COLUMN api_key VARCHAR(64) NULL";
        $conn->query($create_column_sql);
        $api_key = md5(uniqid()); // Generate a default API key
    } catch (Exception $e) {
        // If we can't create the column, just use a temporary API key
        $api_key = md5(uniqid());
    }
} else {
    // If the column exists, fetch the API key
    $api_key_sql = "SELECT api_key FROM admin_settings WHERE username = ?";
    $api_key_stmt = $conn->prepare($api_key_sql);
    $api_key_stmt->bind_param("s", $username);
    $api_key_stmt->execute();
    $api_key_result = $api_key_stmt->get_result();
    $api_key_row = $api_key_result->fetch_assoc();
    $api_key = isset($api_key_row["api_key"]) && !empty($api_key_row["api_key"]) ? $api_key_row["api_key"] : md5(uniqid());
    $api_key_stmt->close();
}
// Sayfalama Ayarları
$limit = 10; // Sayfa başına gösterilecek admin sayısı
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Toplam admin sayısını al (Tekil kullanıcılar)
$total_admins_sql = "SELECT COUNT(DISTINCT username) as total FROM admin_settings";
$total_admins_result = $conn->query($total_admins_sql);
$total_admins = $total_admins_result->fetch_assoc()['total'];
$total_pages = ceil($total_admins / $limit);

// Admin listesini veritabanından çek (Sayfalamalı ve Tekil)
$admin_list_sql = "SELECT * FROM admin_settings GROUP BY username ORDER BY admin_role DESC, username ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($admin_list_sql);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$admin_list_result = $stmt->get_result();

// Hata kontrolü
if (!$admin_list_result) {
    die("Admin listesi sorgusunda hata: " . $conn->error);
}

// IP adresi ve giriş zamanı
$ipAddress = $_SERVER['REMOTE_ADDR'];
$loginTime = date("d.m.Y H:i:s");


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
<html lang="tr" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği - Yönetici Ayarları</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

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
            padding: calc(var(--topbar-height) + 20px) 25px 25px;
            transition: all var(--transition-speed) ease;
            min-height: 100vh;
        }
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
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
        @media (max-width: 1200px) {
            .search-bar {display: none;}
        }
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content {margin-left: 0;}
            .topbar {left: 0;}
            .top-menu {display: none;}
        }
        @media (max-width: 768px) {
            .dashboard-stats {grid-template-columns: 1fr;}
            .content-grid {grid-template-columns: 1fr;}
        }

        /* Dark Theme Overrides */
        <?php if($theme === "dark"): ?>
        .text-muted { color: #adb5bd !important; }
        
        .table, .table td, .table th {
            color: #f8f9fa !important;
            background-color: #1e1e1e !important;
            border-color: #4a5568 !important;
        }
        .table-hover tbody tr:hover td {
            background-color: #2d3748 !important;
        }
        .bg-light, .table-light {
            background-color: #2d3748 !important;
            color: #f8f9fa !important;
        }
        .table-light th {
            color: #f8f9fa !important;
            background-color: #2d3748 !important;
            border-color: #4a5568 !important;
        }
        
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
        
        /* Pagination Dark Mode */
        .pagination .page-link {
            background-color: #2d3748;
            border-color: #4a5568;
            color: #f8f9fa;
        }
        .pagination .page-item.disabled .page-link {
            background-color: #1a202c;
            border-color: #4a5568;
            color: #718096;
        }
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: #fff;
        }
        .pagination .page-link:hover {
            background-color: #4a5568;
            border-color: #4a5568;
            color: #fff;
        }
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
    <div class="topbar">
        <div class="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </div>
        <!-- Top Menu -->
        <div class="top-menu">
            <div class="menu-item">
                <a href="index.php" class="menu-link">Anasayfa</a>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    İşlemler <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="members.php?action=add" class="dropdown-item">
                        <i class="fas fa-plus-circle"></i> Yeni Üye Ekle
                    </a>
                    <a href="icerik-yonetimi.php?action=add" class="dropdown-item">
                        <i class="fas fa-edit"></i> İçerik Düzenle
                    </a>
                    <a href="etkinlikler.php?action=add" class="dropdown-item">
                        <i class="fas fa-tasks"></i> Etkinlik Ekle
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="general_settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i> Sistem Ayarları
                    </a>
                </div>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    Yardım <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="kullanim-kilavuzu.php" class="dropdown-item">
                        <i class="fas fa-book"></i> Kullanım Kılavuzu
                    </a>
                    <a href="sss.php" class="dropdown-item">
                        <i class="fas fa-question-circle"></i> SSS
                    </a>
                    <a href="destekal.php" class="dropdown-item">
                        <i class="fas fa-headset"></i> Destek Al
                    </a>
                </div>
            </div>
        </div>
        <!-- Theme Toggle -->
        <div class="theme-toggle" id="themeToggle">
            <?php if($theme === "dark"): ?>
            <i class="fas fa-sun"></i>
            <?php else: ?>
            <i class="fas fa-moon"></i>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <div class="user-info-content">
                <img src="<?php echo file_exists($profile_image) ? $profile_image : 'https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png'; ?>" alt="<?php echo htmlspecialchars($name); ?>">
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($name); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars(getRoleName($admin_role)); ?></span>
                </div>
                <i class="fas fa-chevron-down ms-2"></i>
            </div>
            <div class="user-dropdown">
                <a href="#" class="user-dropdown-item">
                    <i class="fas fa-user"></i>
                    Profil
                </a>
                <a href="ayarlar.php" class="user-dropdown-item">
                    <i class="fas fa-cog"></i>
                    Ayarlar
                </a>
                <a href="#" class="user-dropdown-item">
                    <i class="fas fa-bell"></i>
                    Bildirimler
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="user-dropdown-item text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    Çıkış Yap
                </a>
            </div>
        </div>
    </div>
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="content-header d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0"><i class="fas fa-user-shield me-2"></i>Admin Ayarları</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Admin Ayarları</li>
                    </ol>
                </nav>
            </div>
            <!-- Hoş Geldin Mesajı -->
            <div class="alert alert-info">
                <i class="fas fa-user me-2"></i>Merhaba, <?php echo htmlspecialchars($name); ?>!
            </div>
            <!-- Hata ve Başarı Mesajları -->
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="row">
                <!-- Profil Bilgileri Güncelleme -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user-edit me-2 text-primary"></i>Profil Bilgileri
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="profile-image-container mb-4">
                                    <img src="<?php echo file_exists($profile_image) ? $profile_image : 'https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png'; ?>" alt="Profil Resmi" class="profile-image">
                                    <label for="profile_image_upload" class="profile-image-edit">
                                        <i class="fas fa-camera"></i>
                                    </label>
                                    <input type="file" id="profile_image_upload" name="profile_image" class="d-none" accept="image/*">
                                </div>
                                <div class="mb-3">
                                    <label for="name" class="form-label">Ad</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="surname" class="form-label">Soyad</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="surname" name="surname" value="<?php echo htmlspecialchars($surname); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">E-posta</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                    </div>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Güncelle
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Şifre Değiştirme -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-key me-2 text-warning"></i>Şifre Değiştir
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Mevcut Şifre</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">Yeni Şifre</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    </div>
                                    <div class="password-strength-container mt-2">
                                        <div class="password-strength"></div>
                                    </div>
                                    <small class="text-muted">Şifreniz en az 8 karakter uzunluğunda olmalı ve büyük harf, küçük harf, rakam ve özel karakter içermelidir.</small>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Yeni Şifre Tekrar</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i class="fas fa-key me-2"></i>Şifreyi Değiştir
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Admin Yönetimi -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users-cog me-2 text-info"></i>Admin Yönetimi
                    </h5>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#adminListCollapse">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <div class="collapse show" id="adminListCollapse">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kullanıcı Adı</th>
                                        <th>Ad</th>
                                        <th>Soyad</th>
                                        <th>E-posta</th>
                                        <th>Rol</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $admin_list_result->data_seek(0); // Result set'i başa sar
                                    while ($admin = $admin_list_result->fetch_assoc()):
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2 bg-<?php echo ($admin['admin_role'] == 'system_admin') ? 'danger' : (($admin['admin_role'] == 'admin') ? 'primary' : 'secondary'); ?> rounded-circle d-flex align-items-center justify-content-center">
                                                        <span class="text-white"><?php echo substr($admin['username'], 0, 1); ?></span>
                                                    </div>
                                                    <?php echo htmlspecialchars($admin['username']); ?>
                                                    <?php if($admin['admin_role'] == 'system_admin'): ?>
                                                        <span class="badge bg-danger ms-2">Site Sahibi</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($admin['name']); ?></td>
                                            <td><?php echo htmlspecialchars($admin['surname']); ?></td>
                                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo ($admin['admin_role'] == 'system_admin') ? 'danger' : (($admin['admin_role'] == 'admin') ? 'primary' : 'secondary'); ?>">
                                                    <?php echo htmlspecialchars(getRoleName($admin['admin_role'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary edit-admin-btn" 
                                                            data-id="<?php echo htmlspecialchars($admin['username']); ?>"
                                                            data-name="<?php echo htmlspecialchars($admin['name']); ?>"
                                                            data-surname="<?php echo htmlspecialchars($admin['surname']); ?>"
                                                            data-email="<?php echo htmlspecialchars($admin['email']); ?>"
                                                            data-role="<?php echo htmlspecialchars($admin['admin_role']); ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if($admin['username'] != $username && $admin_role == 'system_admin' && $admin['admin_role'] != 'system_admin'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger delete-admin-btn"
                                                            data-id="<?php echo htmlspecialchars($admin['username']); ?>"
                                                            data-name="<?php echo htmlspecialchars($admin['name'] . ' ' . $admin['surname']); ?>"
                                                            data-role="<?php echo htmlspecialchars($admin['admin_role']); ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Sayfalama (Pagination) -->
                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Admin listesi sayfalama" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Önceki">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">&laquo;</span>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Sonraki">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">&raquo;</span>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <!-- Yeni Admin Ekleme -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user-plus me-2 text-success"></i>Yeni Admin Ekle
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="add_admin_username" class="form-label">Kullanıcı Adı</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="add_admin_username" name="new_username" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="add_admin_password" class="form-label">Şifre</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" class="form-control" id="add_admin_password" name="new_password" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="add_admin_name" class="form-label">Ad</label>
                                        <input type="text" class="form-control" id="add_admin_name" name="new_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="add_admin_surname" class="form-label">Soyad</label>
                                        <input type="text" class="form-control" id="add_admin_surname" name="new_surname" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="add_admin_email" class="form-label">E-posta</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="add_admin_email" name="new_email" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="add_admin_role" class="form-label">Rol</label>
                                    <select class="form-select" id="add_admin_role" name="new_role">
                                        <option value="staff">Staff</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                </div>
                                <button type="submit" name="add_admin" class="btn btn-success">
                                    <i class="fas fa-user-plus me-2"></i>Admin Ekle
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Site Sahipliğini Aktarma -->
                <?php if ($admin_role == 'system_admin'): ?>
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-exchange-alt me-2 text-danger"></i>Site Sahipliğini Aktar
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Dikkat:</strong> Bu işlem geri alınamaz. Site sahipliğini aktardıktan sonra, sistem yöneticisi olarak tüm yetkilerinizi kaybedeceksiniz.
                            </div>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="new_owner" class="form-label">Yeni Sahip Seç</label>
                                    <select class="form-select" id="new_owner" name="new_owner">
                                        <?php
                                        $admin_list_result->data_seek(0); // Result set'i başa sar
                                        while ($admin = $admin_list_result->fetch_assoc()): ?>
                                            <?php if ($admin['username'] != $username): ?>
                                                <option value="<?php echo htmlspecialchars($admin['username']); ?>">
                                                    <?php echo htmlspecialchars($admin['name'] . ' ' . $admin['surname'] . ' (' . $admin['username'] . ')'); ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="confirmTransfer" required>
                                    <label class="form-check-label" for="confirmTransfer">
                                        Bu işlemin geri alınamayacağını anlıyorum ve onaylıyorum.
                                    </label>
                                </div>
                                <button type="submit" name="transfer_ownership" class="btn btn-danger">
                                    <i class="fas fa-exchange-alt me-2"></i>Sahipliği Aktar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
<!-- API Erişim Bilgileri ve Güvenlik Logları -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-key me-2 text-primary"></i>API Anahtar Yönetimi
                </h5>
                <?php
                // Check count again for button state
                $btn_disabled = ($key_count ?? 0) >= 5 ? 'disabled' : '';
                ?>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#apiKeyModal" <?php echo $btn_disabled; ?>>
                    <i class="fas fa-plus me-1"></i> Yeni Anahtar
                </button>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    API anahtarları ile üçüncü parti uygulamaların belirli verilere erişimini sağlayabilirsiniz.
                </div>
                
                <?php
                // Mevcut API anahtarlarını listele
                $api_keys_sql = "SELECT * FROM api_keys WHERE created_by = ? GROUP BY api_key ORDER BY created_at DESC";
                $stmt = $conn->prepare($api_keys_sql);
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $api_keys_result = $stmt->get_result();
                $key_count = $api_keys_result->num_rows;
                ?>
                
                <?php if($key_count >= 5): ?>
                    <div class="alert alert-warning py-2 small">
                        <i class="fas fa-exclamation-triangle me-1"></i> Maksimum anahtar limitine (5) ulaştınız.
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Anahtar</th>
                                <th>Oluşturulma</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($api_keys_result->num_rows > 0): ?>
                                <?php while ($api_key_row = $api_keys_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span class="badge bg-<?= $api_key_row['is_active'] ? 'success' : 'secondary' ?> me-2">
                                                    <?= $api_key_row['is_active'] ? 'Aktif' : 'Pasif' ?>
                                                </span>
                                                <code class="text-truncate" style="max-width: 150px;"><?= htmlspecialchars($api_key_row['api_key']) ?></code>
                                            </div>
                                        </td>
                                        <td><?= date('d.m.Y H:i', strtotime($api_key_row['created_at'])) ?></td>
                                        <td>
                                            <?php if ($api_key_row['expires_at']): ?>
                                                <span class="badge bg-<?= strtotime($api_key_row['expires_at']) > time() ? 'info' : 'warning' ?>">
                                                    <?= date('d.m.Y', strtotime($api_key_row['expires_at'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Süresiz</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
<div class="btn-group btn-group-sm">
    <button class="btn btn-outline-primary copy-api-key" data-key="<?= htmlspecialchars($api_key_row['api_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <i class="fas fa-copy"></i>
    </button>
    <button class="btn btn-outline-secondary view-api-key" 
        data-id="<?= $api_key_row['id'] ?? '' ?>"
        data-description="<?= htmlspecialchars($api_key_row['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        data-allowed-ips="<?= htmlspecialchars($api_key_row['allowed_ips'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        data-allowed-endpoints="<?= htmlspecialchars($api_key_row['allowed_endpoints'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        data-rate-limit="<?= $api_key_row['rate_limit'] ?? '' ?>">
        <i class="fas fa-eye"></i>
    </button>
    <button class="btn btn-outline-danger revoke-api-key" data-id="<?= $api_key_row['id'] ?? '' ?>">
        <i class="fas fa-ban"></i>
    </button>
</div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">Henüz API anahtarı oluşturulmamış</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Yeni API Anahtarı Oluşturma Modalı -->
<div class="modal fade" id="apiKeyModal" tabindex="-1" aria-labelledby="apiKeyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="apiKeyModalLabel">Yeni API Anahtarı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="apiKeyForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="keyDescription" class="form-label">Açıklama</label>
                            <input type="text" class="form-control" id="keyDescription" name="description" placeholder="Bu anahtarın kullanım amacı">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="keyExpiry" class="form-label">Son Kullanma Tarihi</label>
                            <input type="date" class="form-control" id="keyExpiry" name="expires_at">
                            <small class="text-muted">Boş bırakılırsa süresiz olacaktır</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="allowedIPs" class="form-label">İzin Verilen IP Adresleri</label>
                        <textarea class="form-control" id="allowedIPs" name="allowed_ips" rows="3" placeholder="Her satıra bir IP adresi"></textarea>
                        <small class="text-muted">Boş bırakılırsa tüm IP'lerden erişime izin verilir</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">İzin Verilen Endpointler</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="allEndpoints" checked>
                            <label class="form-check-label" for="allEndpoints">Tüm endpointlere erişim izni ver</label>
                        </div>
                        <div id="endpointSelection" style="display:none; margin-top:10px;">
                            <?php
                            // Örnek endpoint listesi - gerçek uygulamada dinamik olarak oluşturulabilir
                            $endpoints = [
                                '/api/members' => 'Üye Bilgileri',
                                '/api/events' => 'Etkinlikler',
                                '/api/donations' => 'Bağışlar',
                                '/api/gallery' => 'Galeri'
                            ];
                            
                            foreach ($endpoints as $path => $description): ?>
                                <div class="form-check">
                                    <input class="form-check-input endpoint-checkbox" type="checkbox" name="allowed_endpoints[]" value="<?= $path ?>" id="endpoint_<?= md5($path) ?>">
                                    <label class="form-check-label" for="endpoint_<?= md5($path) ?>">
                                        <?= $description ?> (<?= $path ?>)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="rateLimit" class="form-label">Dakikada Maksimum İstek Limiti</label>
                        <input type="number" class="form-control" id="rateLimit" name="rate_limit" value="1000" min="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" name="generate_api_key" class="btn btn-primary">Anahtar Oluştur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- API Anahtar Detayları Modalı -->
<div class="modal fade" id="apiKeyDetailsModal" tabindex="-1" aria-labelledby="apiKeyDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="apiKeyDetailsModalLabel">API Anahtar Detayları</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="apiKeyDetailsContent">
                <!-- Detaylar buraya dinamik olarak yüklenecek -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<script>
// API anahtarı oluşturma formu için JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Tüm endpointleri seçme/kaldırma
    document.getElementById('allEndpoints').addEventListener('change', function() {
        document.getElementById('endpointSelection').style.display = this.checked ? 'none' : 'block';
        document.querySelectorAll('.endpoint-checkbox').forEach(cb => {
            cb.checked = this.checked;
        });
    });
    
    // API anahtarı kopyalama
    document.querySelectorAll('.copy-api-key').forEach(btn => {
        btn.addEventListener('click', function() {
            const key = this.getAttribute('data-key');
            navigator.clipboard.writeText(key).then(() => {
                showToast('API anahtarı panoya kopyalandı!', 'success');
            });
        });
    });
    
    // API anahtar detaylarını görüntüleme
    document.querySelectorAll('.view-api-key').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const description = this.getAttribute('data-description');
            const allowedIPs = this.getAttribute('data-allowed-ips');
            const allowedEndpoints = this.getAttribute('data-allowed-endpoints');
            const rateLimit = this.getAttribute('data-rate-limit');
            
            let content = `
                <div class="mb-3">
                    <label class="form-label">Açıklama</label>
                    <p>${description || 'Belirtilmemiş'}</p>
                </div>
                <div class="mb-3">
                    <label class="form-label">İzin Verilen IP'ler</label>
                    <p>${allowedIPs ? allowedIPs.split('\n').join('<br>') : 'Tüm IP\'lere izin verilmiş'}</p>
                </div>
                <div class="mb-3">
                    <label class="form-label">İzin Verilen Endpointler</label>
                    <p>${allowedEndpoints || 'Tüm endpointlere izin verilmiş'}</p>
                </div>
                <div class="mb-3">
                    <label class="form-label">Dakikada Maksimum İstek</label>
                    <p>${rateLimit}</p>
                </div>
            `;
            
            document.getElementById('apiKeyDetailsContent').innerHTML = content;
            const modal = new bootstrap.Modal(document.getElementById('apiKeyDetailsModal'));
            modal.show();
        });
    });
    
    // API anahtarını iptal etme
    document.querySelectorAll('.revoke-api-key').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            if (confirm('Bu API anahtarını iptal etmek istediğinize emin misiniz?')) {
                fetch('revoke_api_key.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('API anahtarı iptal edildi!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('Hata: ' + data.message, 'danger');
                    }
                });
            }
        });
    });
});


</script>
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-shield-alt me-2 text-success"></i>Güvenlik Logları
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php
                                $logs_sql = "SELECT * FROM security_logs ORDER BY created_at DESC LIMIT 5";
                                $logs_result = $conn->query($logs_sql);
                                
                                if ($logs_result && $logs_result->num_rows > 0):
                                    while ($log = $logs_result->fetch_assoc()):
                                        $statusClass = $log['status'] == 'success' ? 'success' : ($log['status'] == 'warning' ? 'warning' : 'danger');
                                        $timeDiff = time() - strtotime($log['created_at']);
                                        $timeAgo = $timeDiff < 60 ? 'Az önce' : ($timeDiff < 3600 ? floor($timeDiff/60).' dk önce' : ($timeDiff < 86400 ? floor($timeDiff/3600).' saat önce' : date('d.m.Y', strtotime($log['created_at']))));
                                ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1 text-<?php echo $statusClass; ?>">
                                            <?php echo htmlspecialchars($log['action']); ?>
                                        </h6>
                                        <small class="text-muted"><?php echo $timeAgo; ?></small>
                                    </div>
                                    <p class="mb-1 small"><?php echo htmlspecialchars($log['details']); ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($log['username']); ?> &bull;
                                        <i class="fas fa-globe me-1"></i> <?php echo htmlspecialchars($log['ip_address']); ?>
                                    </small>
                                </div>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                <div class="text-center py-3 text-muted">
                                    <i class="fas fa-history fa-2x mb-2"></i><br>
                                    Henüz kayıt bulunmuyor.
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-grid mt-3">
                                <button class="btn btn-outline-secondary" type="button" id="viewAllLogs">
                                    <i class="fas fa-list me-2"></i>Tüm Logları Görüntüle
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Tema Ayarları -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-palette me-2 text-primary"></i>Tema Ayarları
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" name="theme_form">
                        <div class="mb-3">
                            <label class="form-label">Tema Seçimi</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="theme" id="lightTheme" value="light" <?php echo ($theme === "light") ? "checked" : ""; ?>>
                                    <label class="form-check-label" for="lightTheme">
                                        <i class="fas fa-sun me-1"></i> Açık Tema
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="theme" id="darkTheme" value="dark" <?php echo ($theme === "dark") ? "checked" : ""; ?>>
                                    <label class="form-check-label" for="darkTheme">
                                        <i class="fas fa-moon me-1"></i> Koyu Tema
                                    </label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="update_theme" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Tema Ayarlarını Kaydet
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Düzenleme Modal -->
    <div class="modal fade" id="editAdminModal" tabindex="-1" aria-labelledby="editAdminModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editAdminModalLabel">
                        <i class="fas fa-user-edit me-2"></i>Admin Düzenle
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="admin_id" id="edit_admin_id">
                        <input type="hidden" name="current_role" id="edit_current_role">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_name" class="form-label">Ad</label>
                                <input type="text" class="form-control" id="edit_name" name="edit_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_surname" class="form-label">Soyad</label>
                                <input type="text" class="form-control" id="edit_surname" name="edit_surname" required>
                            </div>
                            <div class="col-12">
                                <label for="edit_email" class="form-label">E-posta</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="edit_email" name="edit_email" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="edit_role" class="form-label">Rol</label>
                                <select class="form-select" id="edit_role" name="edit_role">
                                    <option value="staff">Personel (Staff)</option>
                                    <option value="admin">Yönetici (Admin)</option>
                                    <option value="system_admin">Sistem Yöneticisi (System Admin)</option>
                                </select>
                                <div class="form-text mt-2 text-muted">Sistem yöneticisi tüm yetkilere sahiptir.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="edit_admin" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Değişiklikleri Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Admin Silme Modal -->
    <div class="modal fade" id="deleteAdminModal" tabindex="-1" aria-labelledby="deleteAdminModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteAdminModalLabel">
                        <i class="fas fa-user-minus me-2"></i>Admin Sil
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4 text-center">
                        <input type="hidden" name="admin_id" id="delete_admin_id">
                        <input type="hidden" name="admin_role" id="delete_admin_role">
                        <div class="mb-3">
                            <i class="fas fa-exclamation-circle fa-4x text-danger opacity-50"></i>
                        </div>
                        <h5 class="mb-3">Emin misiniz?</h5>
                        <p id="delete_admin_message" class="text-muted mb-0"></p>
                        <div class="alert alert-warning mt-3 mb-0 text-start">
                            <small><i class="fas fa-info-circle me-1"></i> Bu işlem geri alınamaz ve kullanıcı sistemden tamamen kaldırılır.</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light justify-content-center">
                        <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="delete_admin" class="btn btn-danger px-4">
                            <i class="fas fa-trash-alt me-1"></i> Evet, Sil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tüm Logları Görüntüleme Modal -->
    <div class="modal fade" id="allLogsModal" tabindex="-1" aria-labelledby="allLogsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="allLogsModalLabel">Tüm Güvenlik Logları</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tarih</th>
                                    <th>İşlem</th>
                                    <th>Kullanıcı</th>
                                    <th>IP Adresi</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $all_logs_sql = "SELECT * FROM security_logs ORDER BY created_at DESC LIMIT 50";
                                $all_logs_result = $conn->query($all_logs_sql);
                                
                                if ($all_logs_result && $all_logs_result->num_rows > 0):
                                    while ($log = $all_logs_result->fetch_assoc()):
                                        $badgeClass = $log['status'] == 'success' ? 'success' : ($log['status'] == 'warning' ? 'warning' : 'danger');
                                ?>
                                <tr>
                                    <td><?php echo date("d.m.Y H:i:s", strtotime($log['created_at'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($log['action']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($log['details']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['username']); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td><span class="badge bg-<?php echo $badgeClass; ?>"><?php echo ucfirst($log['status']); ?></span></td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3">Kayıt bulunamadı.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                    <button type="button" class="btn btn-primary">Dışa Aktar</button>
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
        
        // Load sidebar state from cookie
        const sidebarCollapsed = document.cookie.split('; ').find(row => row.startsWith('sidebar_collapsed='));
        if (sidebarCollapsed && sidebarCollapsed.split('=')[1] === 'true') {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('sidebar-collapsed');
            topbar.classList.add('sidebar-collapsed');
        }
        
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');
            topbar.classList.toggle('sidebar-collapsed');
            
            // Save state to cookie
            const isCollapsed = sidebar.classList.contains('collapsed');
            document.cookie = `sidebar_collapsed=${isCollapsed}; path=/; max-age=31536000`; // 1 year
        });
        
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
        
        // Copy API Key (Safe Check)
        const copyApiKeyBtn = document.getElementById('copyApiKey');
        if (copyApiKeyBtn) {
            copyApiKeyBtn.addEventListener('click', function() {
                const apiKeyInput = document.getElementById('apiKeyInput');
                if (apiKeyInput) {
                    apiKeyInput.select();
                    document.execCommand('copy');
                    showToast('API anahtarı panoya kopyalandı!', 'success');
                }
            });
        }
        
        // Regenerate API Key (Safe Check)
        const regenerateApiKeyBtn = document.getElementById('regenerateApiKey');
        if (regenerateApiKeyBtn) {
            regenerateApiKeyBtn.addEventListener('click', function() {
                if (confirm('API anahtarını yenilemek istediğinize emin misiniz? Mevcut anahtar geçersiz olacaktır.')) {
                    const form = document.querySelector('form[name="generate_api_key"]');
                    if (form) form.submit();
                }
            });
        }
                // View All Logs
        document.getElementById('viewAllLogs').addEventListener('click', function() {
            const logsModal = new bootstrap.Modal(document.getElementById('allLogsModal'));
            logsModal.show();
        });
        
        // Form validation
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });
        
        // Password strength indicator
        const newPasswordInput = document.getElementById('new_password');
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 8) strength += 1;
                if (password.match(/[a-z]+/)) strength += 1;
                if (password.match(/[A-Z]+/)) strength += 1;
                if (password.match(/[0-9]+/)) strength += 1;
                if (password.match(/[^a-zA-Z0-9]+/)) strength += 1;
                
                const strengthBar = this.parentElement.nextElementSibling.querySelector('.password-strength');
                if (strengthBar) {
                    strengthBar.style.width = (strength * 20) + '%';
                    
                    if (strength <= 2) {
                        strengthBar.className = 'password-strength bg-danger';
                    } else if (strength <= 3) {
                        strengthBar.className = 'password-strength bg-warning';
                    } else {
                        strengthBar.className = 'password-strength bg-success';
                    }
                }
            });
        }
        
        // Profile Image Preview
        const profileImageUpload = document.getElementById('profile_image_upload');
        if (profileImageUpload) {
            profileImageUpload.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.querySelector('.profile-image').src = e.target.result;
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }
        
        // Event Delegation for Edit/Delete Buttons (More robust)
        document.body.addEventListener('click', function(e) {
            // Edit Button Click
            const editBtn = e.target.closest('.edit-admin-btn');
            if (editBtn) {
                const adminId = editBtn.getAttribute('data-id');
                const adminName = editBtn.getAttribute('data-name');
                const adminSurname = editBtn.getAttribute('data-surname');
                const adminEmail = editBtn.getAttribute('data-email');
                const adminRole = editBtn.getAttribute('data-role');
                
                if (document.getElementById('edit_admin_id')) document.getElementById('edit_admin_id').value = adminId;
                if (document.getElementById('edit_name')) document.getElementById('edit_name').value = adminName;
                if (document.getElementById('edit_surname')) document.getElementById('edit_surname').value = adminSurname;
                if (document.getElementById('edit_email')) document.getElementById('edit_email').value = adminEmail;
                if (document.getElementById('edit_role')) document.getElementById('edit_role').value = adminRole;
                if (document.getElementById('edit_current_role')) document.getElementById('edit_current_role').value = adminRole;
                
                // Disable system_admin option logic
                const systemAdminOption = document.querySelector('#edit_role option[value="system_admin"]');
                if (systemAdminOption) {
                    systemAdminOption.disabled = (adminRole === 'system_admin');
                }
                
                const modalEl = document.getElementById('editAdminModal');
                if (modalEl) {
                    const editModal = new bootstrap.Modal(modalEl);
                    editModal.show();
                }
            }

            // Delete Button Click
            const deleteBtn = e.target.closest('.delete-admin-btn');
            if (deleteBtn) {
                const adminId = deleteBtn.getAttribute('data-id');
                const adminName = deleteBtn.getAttribute('data-name');
                const adminRole = deleteBtn.getAttribute('data-role');
                
                if (document.getElementById('delete_admin_id')) document.getElementById('delete_admin_id').value = adminId;
                if (document.getElementById('delete_admin_role')) document.getElementById('delete_admin_role').value = adminRole;
                if (document.getElementById('delete_admin_message')) document.getElementById('delete_admin_message').textContent = `${adminName} adlı yöneticiyi silmek istediğinize emin misiniz? Bu işlem geri al��namaz.`;
                
                const modalEl = document.getElementById('deleteAdminModal');
                if (modalEl) {
                    const deleteModal = new bootstrap.Modal(modalEl);
                    deleteModal.show();
                }
            }
        });
        
        // Toast notification function
        function showToast(message, type = 'info') {
            // Create toast container if it doesn't exist
            let toastContainer = document.querySelector('.toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
                document.body.appendChild(toastContainer);
            }
            
            // Create toast element
            const toastEl = document.createElement('div');
            toastEl.className = `toast align-items-center text-white bg-${type} border-0`;
            toastEl.setAttribute('role', 'alert');
            toastEl.setAttribute('aria-live', 'assertive');
            toastEl.setAttribute('aria-atomic', 'true');
            
            // Toast content
            toastEl.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            `;
            
            // Add toast to container
            toastContainer.appendChild(toastEl);
            
            // Initialize and show toast
            const toast = new bootstrap.Toast(toastEl, {
                autohide: true,
                delay: 3000
            });
            toast.show();
            
            // Remove toast after it's hidden
            toastEl.addEventListener('hidden.bs.toast', function() {
                toastEl.remove();
            });
        }
        
        // Confirm password match validation
        const confirmPasswordInput = document.getElementById('confirm_password');
        if (confirmPasswordInput && newPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                if (this.value !== newPasswordInput.value) {
                    this.setCustomValidity('Şifreler eşleşmiyor');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            newPasswordInput.addEventListener('input', function() {
                if (confirmPasswordInput.value !== '' && confirmPasswordInput.value !== this.value) {
                    confirmPasswordInput.setCustomValidity('Şifreler eşleşmiyor');
                } else {
                    confirmPasswordInput.setCustomValidity('');
                }
            });
        }
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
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
    </script>
    
</body>
</html>