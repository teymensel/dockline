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

// Etkinlikler tablosunu yeniden oluştur (sütun uyumsuzluğu nedeniyle)
$drop_events_table = "DROP TABLE IF EXISTS events";
$conn->query($drop_events_table);

$create_events_table = "CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    end_date DATETIME,
    location VARCHAR(255),
    capacity INT DEFAULT 0,
    registered_count INT DEFAULT 0,
    price DECIMAL(10,2) DEFAULT 0,
    status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
    image VARCHAR(500),
    organizer VARCHAR(100),
    contact_info VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_events_table);

// Etkinlik katılımcıları tablosunu oluştur (yoksa)
$create_participants_table = "CREATE TABLE IF NOT EXISTS event_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
)";
$conn->query($create_participants_table);

// Etkinlikleri çek
$events_query = "SELECT * FROM events ORDER BY event_date DESC";
$events_result = $conn->query($events_query);
$events = $events_result ? $events_result->fetch_all(MYSQLI_ASSOC) : [];

// Form gönderildiğinde işlemleri yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["form_type"])) {
        $form_type = $_POST["form_type"];
        
        switch ($form_type) {
            case 'add_event':
                $title = $_POST["event_title"] ?? '';
                $description = $_POST["event_description"] ?? '';
                $event_date = $_POST["event_date"] ?? '';
                $end_date = $_POST["end_date"] ?? '';
                $location = $_POST["location"] ?? '';
                $capacity = $_POST["capacity"] ?? 0;
                $price = $_POST["price"] ?? 0;
                $organizer = $_POST["organizer"] ?? '';
                $contact_info = $_POST["contact_info"] ?? '';
                
                // Etkinlik resmi yükleme
                $image_path = '';
                if (!empty($_FILES["event_image"]["name"])) {
                    $targetDir = "../uploads/events/";
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $fileName = time() . "_" . basename($_FILES["event_image"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES["event_image"]["tmp_name"], $targetFilePath)) {
                        $image_path = "uploads/events/" . $fileName;
                    }
                }
                
                $sql = "INSERT INTO events (title, description, event_date, end_date, location, capacity, price, image, organizer, contact_info, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssissss", $title, $description, $event_date, $end_date, $location, $capacity, $price, $image_path, $organizer, $contact_info);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Etkinlik başarıyla eklendi.";
                } else {
                    $_SESSION['error_message'] = "Etkinlik eklenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'delete_event':
                $event_id = $_POST["event_id"] ?? 0;
                
                // Etkinlik resmini al ve sil
                $image_query = "SELECT image FROM events WHERE id = ?";
                $stmt = $conn->prepare($image_query);
                $stmt->bind_param("i", $event_id);
                $stmt->execute();
                $image_result = $stmt->get_result();
                $image_data = $image_result->fetch_assoc();
                $stmt->close();
                
                if ($image_data && $image_data['image'] && file_exists("../" . $image_data['image'])) {
                    unlink("../" . $image_data['image']);
                }
                
                $sql = "DELETE FROM events WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $event_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Etkinlik başarıyla silindi.";
                } else {
                    $_SESSION['error_message'] = "Etkinlik silinirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'update_status':
                $event_id = $_POST["event_id"] ?? 0;
                $new_status = $_POST["new_status"] ?? '';
                
                $sql = "UPDATE events SET status = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $new_status, $event_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Etkinlik durumu güncellendi.";
                } else {
                    $_SESSION['error_message'] = "Durum güncellenirken bir hata oluştu: " . $conn->error;
                }
                $stmt->close();
                break;
        }
        
        // Sayfayı yenile
        header("Location: etkinlikler.php");
        exit;
    }
}

// Etkinlikleri yeniden çek
$events_query = "SELECT * FROM events ORDER BY event_date DESC";
$events_result = $conn->query($events_query);
$events = $events_result ? $events_result->fetch_all(MYSQLI_ASSOC) : [];

// Etkinlik istatistikleri
$upcoming_count = count(array_filter($events, function($e) { return $e['status'] == 'upcoming'; }));
$ongoing_count = count(array_filter($events, function($e) { return $e['status'] == 'ongoing'; }));
$completed_count = count(array_filter($events, function($e) { return $e['status'] == 'completed'; }));
$total_participants = array_sum(array_column($events, 'registered_count'));
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etkinlik Yönetimi - Hacıkışla Köyü Derneği</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #4cc9f0; --warning-color: #f39c12; --danger-color: #e74c3c;
            --text-color: #f8f9fa; --body-bg: #121212; --card-bg: #1e1e1e;
            --border-color: rgba(255,255,255,0.1); --input-bg: #2d3748; --input-color: #f8f9fa;
            <?php else: ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #4cc9f0; --warning-color: #f39c12; --danger-color: #e74c3c;
            --text-color: #111827; --body-bg: #f9fafb; --card-bg: #ffffff;
            --border-color: rgba(0,0,0,0.1); --input-bg: #ffffff; --input-color: #111827;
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
        .event-image {width: 80px; height: 60px; object-fit: cover; border-radius: 8px;}
        .status-upcoming {background-color: #0d6efd;} .status-ongoing {background-color: #198754;}
        .status-completed {background-color: #6c757d;} .status-cancelled {background-color: #dc3545;}
        .nav-menu a {text-decoration: none; color: inherit; display: block;}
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
            color: #f8f9fa; /* Removed !important to allow specific text colors to override */
        }
        /* Specific overrides for icons in cards to stay white unless colored */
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
                <i class="fas fa-calendar-alt me-2"></i>Etkinlik Yönetimi
            </h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEventModal">
                <i class="fas fa-plus me-1"></i> Yeni Etkinlik Ekle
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

        <!-- Event Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-plus fa-2x text-primary mb-2"></i>
                        <h4><?php echo $upcoming_count; ?></h4>
                        <p class="mb-0">Yaklaşan Etkinlikler</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-check fa-2x text-success mb-2"></i>
                        <h4><?php echo $ongoing_count; ?></h4>
                        <p class="mb-0">Devam Eden</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-times fa-2x text-secondary mb-2"></i>
                        <h4><?php echo $completed_count; ?></h4>
                        <p class="mb-0">Tamamlanan</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x text-warning mb-2"></i>
                        <h4><?php echo $total_participants; ?></h4>
                        <p class="mb-0">Toplam Katılımcı</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Events Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Etkinlikler</h5>
            </div>
            <div class="card-body">
                <?php if (empty($events)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Henüz etkinlik eklenmemiş</h5>
                    <p class="text-muted">İlk etkinliğinizi eklemek için "Yeni Etkinlik Ekle" butonuna tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Resim</th>
                                <th>Etkinlik Adı</th>
                                <th>Tarih</th>
                                <th>Konum</th>
                                <th>Kapasite</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                            <tr>
                                <td>
                                    <?php if ($event['image']): ?>
                                        <img src="../<?php echo htmlspecialchars($event['image']); ?>" alt="Etkinlik" class="event-image">
                                    <?php else: ?>
                                        <div class="event-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-calendar text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($event['description'], 0, 50)) . (strlen($event['description']) > 50 ? '...' : ''); ?></small>
                                </td>
                                <td>
                                    <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
                                    <?php if ($event['end_date']): ?>
                                        <br><small class="text-muted">- <?php echo date('d.m.Y H:i', strtotime($event['end_date'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td>
                                    <?php echo $event['registered_count']; ?> / <?php echo $event['capacity']; ?>
                                    <?php if ($event['capacity'] > 0): ?>
                                        <div class="progress mt-1" style="height: 4px;">
                                            <div class="progress-bar" style="width: <?php echo ($event['capacity'] > 0) ? ($event['registered_count'] / $event['capacity'] * 100) : 0; ?>%"></div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_text = [
                                        'upcoming' => 'Yaklaşan',
                                        'ongoing' => 'Devam Ediyor',
                                        'completed' => 'Tamamlandı',
                                        'cancelled' => 'İptal'
                                    ];
                                    ?>
                                    <span class="badge status-<?php echo $event['status']; ?>">
                                        <?php echo $status_text[$event['status']] ?? $event['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" onclick="viewParticipants(<?php echo $event['id']; ?>)">
                                            <i class="fas fa-users"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $event['id']; ?>, 'upcoming')">Yaklaşan</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $event['id']; ?>, 'ongoing')">Devam Ediyor</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $event['id']; ?>, 'completed')">Tamamlandı</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $event['id']; ?>, 'cancelled')">İptal</a></li>
                                            </ul>
                                        </div>
                                        <button class="btn btn-outline-danger" onclick="deleteEvent(<?php echo $event['id']; ?>)">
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

<!-- Add Event Modal -->
<div class="modal fade" id="addEventModal" tabindex="-1" aria-labelledby="addEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addEventModalLabel">Yeni Etkinlik Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="form_type" value="add_event">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="event_title" class="form-label">Etkinlik Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="event_title" name="event_title" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="capacity" class="form-label">Kapasite</label>
                            <input type="number" class="form-control" id="capacity" name="capacity" min="0" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="event_description" class="form-label">Açıklama</label>
                        <textarea class="form-control" id="event_description" name="event_description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="event_date" class="form-label">Başlangıç Tarihi <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="event_date" name="event_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">Bitiş Tarihi</label>
                            <input type="datetime-local" class="form-control" id="end_date" name="end_date">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="location" class="form-label">Konum</label>
                            <input type="text" class="form-control" id="location" name="location">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">Ücret (₺)</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="organizer" class="form-label">Organizatör</label>
                            <input type="text" class="form-control" id="organizer" name="organizer" value="<?php echo htmlspecialchars($name . ' ' . $surname); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="contact_info" class="form-label">İletişim Bilgisi</label>
                            <input type="text" class="form-control" id="contact_info" name="contact_info">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="event_image" class="form-label">Etkinlik Resmi</label>
                        <input type="file" class="form-control" id="event_image" name="event_image" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Etkinlik Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Participants Modal -->
<div class="modal fade" id="participantsModal" tabindex="-1" aria-labelledby="participantsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="participantsModalLabel">Etkinlik Katılımcıları</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="participantsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Yükleniyor...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="exportParticipants()">
                    <i class="fas fa-download me-1"></i> Excel'e Aktar
                </button>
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

    function viewParticipants(eventId) {
        const modal = new bootstrap.Modal(document.getElementById('participantsModal'));
        modal.show();
        
        // Load participants via AJAX (simulated)
        setTimeout(() => {
            document.getElementById('participantsContent').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Henüz katılımcı yok</h5>
                    <p class="text-muted">Bu etkinliğe henüz kimse kayıt olmamış.</p>
                </div>
            `;
        }, 1000);
    }

    function updateStatus(eventId, newStatus) {
        if (confirm('Etkinlik durumunu değiştirmek istediğinizden emin misiniz?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="form_type" value="update_status">
                <input type="hidden" name="event_id" value="${eventId}">
                <input type="hidden" name="new_status" value="${newStatus}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deleteEvent(id) {
        if (confirm('Bu etkinliği silmek istediğinizden emin misiniz?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="form_type" value="delete_event">
                <input type="hidden" name="event_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function exportParticipants() {
        // Export functionality would be implemented here
        alert('Katılımcı listesi Excel formatında indirilecek.');
    }

    // Set minimum date to today for new events
    document.addEventListener('DOMContentLoaded', function() {
        const eventDateInput = document.getElementById('event_date');
        const endDateInput = document.getElementById('end_date');
        
        if (eventDateInput) {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
            eventDateInput.min = minDateTime;
            
            // Update end date minimum when start date changes
            eventDateInput.addEventListener('change', function() {
                endDateInput.min = this.value;
            });
        }
    });
</script>
</body>
</html>