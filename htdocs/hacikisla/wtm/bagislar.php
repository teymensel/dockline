<?php
include('../database.php');
date_default_timezone_set('Europe/Istanbul');
session_start();

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

require_once('config.php');
$currentPage = basename($_SERVER['PHP_SELF']);
$username = $_SESSION["username"] ?? null;

if (!$username) {
    header("Location: login.php");
    exit;
}

// Kullanıcı bilgilerini al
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

// Tabloları oluştur
$conn->query("CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(255) NOT NULL,
    donor_email VARCHAR(255),
    donor_phone VARCHAR(20),
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(100),
    donation_type ENUM('one_time', 'monthly', 'yearly') DEFAULT 'one_time',
    payment_method VARCHAR(50),
    message TEXT,
    anonymous BOOLEAN DEFAULT FALSE,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Fix missing columns
$cols_to_add = [
    'category' => 'VARCHAR(100)',
    'donation_type' => "VARCHAR(50) DEFAULT 'one_time'",
    'message' => 'TEXT',
    'anonymous' => 'TINYINT(1) DEFAULT 0'
];

foreach ($cols_to_add as $col => $def) {
    $check = $conn->query("SHOW COLUMNS FROM donations LIKE '$col'");
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE donations ADD COLUMN $col $def");
    }
}

// Fix ID Auto Increment if missing
$check_id = $conn->query("SHOW COLUMNS FROM donations WHERE Field = 'id' AND Extra LIKE '%auto_increment%'");
if ($check_id && $check_id->num_rows == 0) {
    @$conn->query("ALTER TABLE donations MODIFY id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
}

// Make other columns nullable to prevent INSERT errors
$optional_cols = ['donation_date', 'payment_status', 'payment_gateway', 'transaction_id', 'ip_address', 'created_by', 'user_id', 'notes'];
foreach($optional_cols as $col) {
    $res = $conn->query("SHOW COLUMNS FROM donations LIKE '$col'");
    if($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $type = $row['Type'];
        @$conn->query("ALTER TABLE donations MODIFY $col $type NULL DEFAULT NULL");
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS donation_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    target_amount DECIMAL(10,2),
    collected_amount DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Form işlemleri
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["form_type"])) {
    $form_type = $_POST["form_type"];
    
    if ($form_type === 'add_donation') {
        $donor_name = $_POST["donor_name"] ?? '';
        $donor_email = $_POST["donor_email"] ?? '';
        $donor_phone = $_POST["donor_phone"] ?? '';
        $amount = $_POST["amount"] ?? 0;
        $category = $_POST["category"] ?? '';
        $donation_type = $_POST["donation_type"] ?? 'one_time';
        $payment_method = $_POST["payment_method"] ?? '';
        $message = $_POST["message"] ?? '';
        $anonymous = isset($_POST["anonymous"]) ? 1 : 0;
        
        if ($donor_name && $amount > 0) {
            // Admin eklediği için varsayılan olarak 'completed' (onaylı) olsun
            $status = 'completed';
            $sql = "INSERT INTO donations (donor_name, donor_email, donor_phone, amount, category, donation_type, payment_method, message, anonymous, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssdssssis", $donor_name, $donor_email, $donor_phone, $amount, $category, $donation_type, $payment_method, $message, $anonymous, $status);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Bağış kaydı onaylı olarak eklendi.";
            } else {
                $_SESSION['error_message'] = "Bağış kaydı eklenirken bir hata oluştu.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Lütfen gerekli alanları doldurun.";
        }
    }
    
    if ($form_type === 'delete_donation') {
        $donation_id = $_POST["donation_id"] ?? 0;
        if ($donation_id) {
            $conn->query("DELETE FROM donations WHERE id = $donation_id");
            $_SESSION['success_message'] = "Bağış kaydı silindi.";
        }
    }

    if ($form_type === 'approve_donation') {
        $donation_id = $_POST["donation_id"] ?? 0;
        if ($donation_id) {
            $conn->query("UPDATE donations SET status = 'completed' WHERE id = $donation_id");
            $_SESSION['success_message'] = "Bağış onaylandı.";
        }
    }

    if ($form_type === 'edit_donation') {
        $id = $_POST['donation_id'];
        $donor_name = $_POST['donor_name'];
        $amount = $_POST['amount'];
        $category = $_POST['category'];
        $status = $_POST['status'];
        
        $stmt = $conn->prepare("UPDATE donations SET donor_name=?, amount=?, category=?, status=? WHERE id=?");
        $stmt->bind_param("sdssi", $donor_name, $amount, $category, $status, $id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Bağış güncellendi.";
        }
        $stmt->close();
    }

    if ($form_type === 'bulk_action') {
        $ids = $_POST['selected_ids'] ?? [];
        $action = $_POST['action_type'];
        
        if (!empty($ids) && is_array($ids)) {
            $ids_str = implode(',', array_map('intval', $ids));
            
            if ($action === 'delete') {
                $conn->query("DELETE FROM donations WHERE id IN ($ids_str)");
                $_SESSION['success_message'] = count($ids) . " kayıt silindi.";
            } elseif ($action === 'approve') {
                $conn->query("UPDATE donations SET status = 'completed' WHERE id IN ($ids_str)");
                $_SESSION['success_message'] = count($ids) . " kayıt onaylandı.";
            }
        }
    }
    
    header("Location: bagislar.php");
    exit;
}

// Verileri çek
$donations_result = $conn->query("SELECT * FROM donations ORDER BY created_at DESC");
$donations = $donations_result ? $donations_result->fetch_all(MYSQLI_ASSOC) : [];

$categories_result = $conn->query("SELECT * FROM donation_categories ORDER BY name");
$donation_categories = $categories_result ? $categories_result->fetch_all(MYSQLI_ASSOC) : [];

// İstatistikler
$stats_result = $conn->query("SELECT COUNT(*) as total_donations, COALESCE(SUM(amount), 0) as total_amount, COALESCE(AVG(amount), 0) as avg_amount, COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_donations FROM donations");
$stats = $stats_result ? $stats_result->fetch_assoc() : ['total_donations' => 0, 'total_amount' => 0, 'avg_amount' => 0, 'completed_donations' => 0];
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bağış Yönetimi - Hacıkışla Köyü Derneği</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Dark Mode Card Visibility Fix */
        body.dark-theme .stat-card, body.dark-theme .card {
            background-color: #2d3748 !important;
            border: 1px solid #4a5568 !important;
        }
        body.dark-theme .stat-card h4, body.dark-theme .stat-card p,
        body.dark-theme .card-header h5 {
            color: #f8f9fa !important;
        }

        /* Modern CSS Variables (Matching index.php) */
        :root {
            <?php if($theme === "dark"): ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #28a745; --warning-color: #ffc107; --danger-color: #dc3545;
            --text-color: #f8f9fa; --body-bg: #121212; --card-bg: #1e1e1e;
            --border-color: rgba(255,255,255,0.1); --input-bg: #2d3748; --input-color: #f8f9fa;
            --muted-color: #adb5bd; --table-header-bg: #2d3748; --table-header-color: #f8f9fa;
            <?php else: ?>
            --primary-color: #4361ee; --secondary-color: #3f37c9; --accent-color: #4895ef;
            --success-color: #28a745; --warning-color: #ffc107; --danger-color: #dc3545;
            --text-color: #111827; --body-bg: #f9fafb; --card-bg: #ffffff;
            --border-color: rgba(0,0,0,0.1); --input-bg: #ffffff; --input-color: #111827;
            --muted-color: #6c757d; --table-header-bg: #f8f9fa; --table-header-color: #495057;
            <?php endif; ?>
            --sidebar-width: 260px; --sidebar-collapsed-width: 70px; --topbar-height: 70px;
            --transition-speed: 0.3s; --border-radius: 12px; --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        * {margin: 0; padding: 0; box-sizing: border-box;}
        body {font-family: 'Inter', sans-serif; background: var(--body-bg); color: var(--text-color); overflow-x: hidden;}
        
        /* Scrollbar */
        ::-webkit-scrollbar {width: 6px; height: 6px;}
        ::-webkit-scrollbar-track {background: var(--body-bg);}
        ::-webkit-scrollbar-thumb {background: var(--primary-color); border-radius: 3px;}
        
        /* Layout */
        .sidebar {position: fixed; left: 0; top: 0; height: 100vh; width: var(--sidebar-width); background: var(--card-bg); z-index: 1000; transition: all 0.3s; overflow-y: auto; border-right: 1px solid var(--border-color);}
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar-header {padding: 20px; text-align: center; border-bottom: 1px solid var(--border-color);}
        .sidebar-header img {max-width: 120px; margin-bottom: 10px; transition: all 0.3s;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar.collapsed .sidebar-header h5, .sidebar.collapsed .nav-item span {display: none;}
        
        .nav-menu {padding: 15px 0;}
        .nav-item {padding: 12px 20px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; border-radius: 8px; margin: 5px 10px; color: var(--muted-color); text-decoration: none;}
        .nav-item:hover {background: var(--input-bg); color: var(--primary-color);}
        .nav-item.active {background: var(--primary-color); color: white;}
        .nav-item i {margin-right: 10px; width: 20px; text-align: center;}
        
        .topbar {position: fixed; top: 0; left: var(--sidebar-width); right: 0; height: var(--topbar-height); background: var(--card-bg); display: flex; align-items: center; padding: 0 25px; z-index: 999; transition: all 0.3s; border-bottom: 1px solid var(--border-color);}
        .topbar.sidebar-collapsed {left: var(--sidebar-collapsed-width);}
        .toggle-sidebar {font-size: 1.2rem; cursor: pointer; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s; color: var(--muted-color);}
        .toggle-sidebar:hover {background: var(--input-bg); color: var(--primary-color);}
        
        .user-info {margin-left: auto; position: relative;}
        .user-info-content {display: flex; align-items: center; padding: 8px 15px; border-radius: 50px; cursor: pointer; transition: all 0.3s;}
        .user-info-content:hover {background: var(--input-bg);}
        .user-info img {width: 38px; height: 38px; border-radius: 50%; margin-right: 10px; object-fit: cover;}
        
        .main-content {margin-left: var(--sidebar-width); padding: calc(var(--topbar-height) + 20px) 25px 25px; transition: all 0.3s; min-height: 100vh;}
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
        
        /* Components */
        .card {background: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--box-shadow); border: 1px solid var(--border-color); margin-bottom: 25px;}
        .card-header {background: transparent; border-bottom: 1px solid var(--border-color); padding: 20px; font-weight: 600;}
        .btn {border-radius: 8px; padding: 8px 16px; font-weight: 500;}
        
        .table {color: var(--text-color); vertical-align: middle;}
        .table th {background-color: var(--table-header-bg); color: var(--table-header-color); border-bottom: 2px solid var(--border-color);}
        .table td {border-color: var(--border-color);}
        
        /* Dark Mode Specifics */
        .text-muted {color: var(--muted-color) !important;}
        .form-control, .form-select {background-color: var(--input-bg); border: 1px solid var(--border-color); color: var(--text-color);}
        .form-control:focus {background-color: var(--input-bg); color: var(--text-color); border-color: var(--primary-color);}
        
        /* Modal Dark Mode */
        body.dark-theme .modal-content {
            background-color: #1e1e1e;
            color: #f8f9fa;
            border: 1px solid rgba(255,255,255,0.1);
        }
        body.dark-theme .modal-header, body.dark-theme .modal-footer {
            border-color: rgba(255,255,255,0.1);
        }
        body.dark-theme .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        
        /* Stats & Headers Dark Mode */
        body.dark-theme .stat-card h4, body.dark-theme .stat-card p,
        body.dark-theme .card-header h5 {
            color: #f8f9fa !important;
        }
        
        body.dark-theme .stat-card, body.dark-theme .card {
            background-color: #2d3748;
            border: 1px solid #4a5568;
        }

        /* Checkbox wrapper */
        .form-check-input {cursor: pointer;}
        
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
        }
        
        /* Dark Mode Fixes */
        body.dark-theme .stat-card, body.dark-theme .card {
            background-color: #2d3748 !important;
            border: 1px solid #4a5568 !important;
        }
        body.dark-theme .stat-card h4, body.dark-theme .stat-card p,
        body.dark-theme .card-header h5 {
            color: #f8f9fa !important;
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
    
    <div class="search-bar d-none d-md-block ms-3">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Ara...">
    </div>

    <div class="ms-auto d-flex align-items-center">
        <!-- Notifications -->
        <div class="notifications me-3">
            <div class="notifications-icon">
                <i class="fas fa-bell"></i>
            </div>
        </div>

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
</div>

<!-- Main Content -->
<div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
    <div class="container-fluid p-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">
                <i class="fas fa-hand-holding-heart me-2"></i>Bağış Yönetimi
            </h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDonationModal">
                <i class="fas fa-plus me-1"></i> Yeni Bağış Ekle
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

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="icon-wrapper mb-2">
                        <i class="fas fa-hand-holding-heart fa-2x text-primary"></i>
                    </div>
                    <h4><?php echo number_format($stats['total_donations']); ?></h4>
                    <p class="mb-0">Toplam Bağış</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="icon-wrapper mb-2">
                        <i class="fas fa-lira-sign fa-2x text-success"></i>
                    </div>
                    <h4><?php echo number_format($stats['total_amount'], 2); ?> ₺</h4>
                    <p class="mb-0">Toplam Tutar</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="icon-wrapper mb-2">
                        <i class="fas fa-chart-line fa-2x text-warning"></i>
                    </div>
                    <h4><?php echo number_format($stats['avg_amount'], 2); ?> ₺</h4>
                    <p class="mb-0">Ortalama Bağış</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="icon-wrapper mb-2">
                        <i class="fas fa-check-circle fa-2x text-info"></i>
                    </div>
                    <h4><?php echo number_format($stats['completed_donations']); ?></h4>
                    <p class="mb-0">Tamamlanan</p>
                </div>
            </div>
        </div>

        <!-- Donations Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Bağışlar</h5>
                
                <!-- Bulk Actions -->
                <div class="bulk-actions d-none" id="bulkActions">
                    <form method="post" class="d-inline" id="bulkForm">
                        <input type="hidden" name="form_type" value="bulk_action">
                        <input type="hidden" name="action_type" id="bulkActionType">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-success" onclick="submitBulk('approve')">
                                <i class="fas fa-check"></i> Seçilenleri Onayla
                            </button>
                            <button type="button" class="btn btn-danger" onclick="submitBulk('delete')">
                                <i class="fas fa-trash"></i> Seçilenleri Sil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($donations)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-hand-holding-heart fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Henüz bağış kaydı bulunmuyor</h5>
                    <p class="text-muted">İlk bağış kaydını eklemek için "Yeni Bağış Ekle" butonuna tıklayın.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="40">
                                    <input type="checkbox" class="form-check-input" id="selectAll">
                                </th>
                                <th>Bağışçı</th>
                                <th>Tutar</th>
                                <th>Kategori</th>
                                <th>Tür</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input donation-checkbox" name="selected_ids[]" value="<?php echo $donation['id']; ?>" form="bulkForm">
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($donation['donor_name'] ?? ''); ?></strong>
                                    <?php if (!empty($donation['donor_email'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($donation['donor_email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-success"><?php echo number_format($donation['amount'] ?? 0, 2); ?> ₺</span>
                                </td>
                                <td>
                                    <?php if (!empty($donation['category'])): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($donation['category']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $type_labels = [
                                        'one_time' => 'Tek Seferlik',
                                        'monthly' => 'Aylık',
                                        'yearly' => 'Yıllık'
                                    ];
                                    echo $type_labels[$donation['donation_type']] ?? $donation['donation_type'];
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $status_labels = [
                                        'pending' => ['Beklemede', 'warning'],
                                        'completed' => ['Tamamlandı', 'success'],
                                        'cancelled' => ['İptal Edildi', 'danger']
                                    ];
                                    $status_info = $status_labels[$donation['status']] ?? [$donation['status'], 'secondary'];
                                    ?>
                                    <span class="badge bg-<?php echo $status_info[1]; ?>">
                                        <?php echo $status_info[0]; ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('d.m.Y H:i', strtotime($donation['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if($donation['status'] != 'completed'): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="form_type" value="approve_donation">
                                                <input type="hidden" name="donation_id" value="<?php echo $donation['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Onayla">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-primary btn-sm edit-donation-btn"
                                                data-id="<?php echo $donation['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($donation['donor_name']); ?>"
                                                data-amount="<?php echo $donation['amount']; ?>"
                                                data-category="<?php echo htmlspecialchars($donation['category']); ?>"
                                                data-status="<?php echo $donation['status']; ?>"
                                                title="Düzenle">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <?php if (!empty($donation['message'])): ?>
                                            <button class="btn btn-info btn-sm"
                                                    onclick="showMessage('<?php echo htmlspecialchars($donation['message'], ENT_QUOTES); ?>')"
                                                    title="Mesajı Görüntüle">
                                                <i class="fas fa-comment"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <form method="post" style="display: inline;"
                                              onsubmit="return confirm('Bu bağış kaydını silmek istediğinizden emin misiniz?')">
                                            <input type="hidden" name="form_type" value="delete_donation">
                                            <input type="hidden" name="donation_id" value="<?php echo $donation['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Sil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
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

<!-- Add Donation Modal -->
<div class="modal fade" id="addDonationModal" tabindex="-1" aria-labelledby="addDonationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addDonationModalLabel">Bağış Kaydı Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <input type="hidden" name="form_type" value="add_donation">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="donor_name" class="form-label">Bağışçı Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="donor_name" name="donor_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="amount" class="form-label">Miktar (₺) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="donor_email" class="form-label">E-posta</label>
                            <input type="email" class="form-control" id="donor_email" name="donor_email">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="donor_phone" class="form-label">Telefon</label>
                            <input type="tel" class="form-control" id="donor_phone" name="donor_phone">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="category" class="form-label">Kategori</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Kategori Seçin</option>
                                <?php foreach ($donation_categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                                <option value="Genel">Genel</option>
                                <option value="Eğitim">Eğitim</option>
                                <option value="Sağlık">Sağlık</option>
                                <option value="Altyapı">Altyapı</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="donation_type" class="form-label">Bağış Türü</label>
                            <select class="form-select" id="donation_type" name="donation_type">
                                <option value="one_time">Tek Seferlik</option>
                                <option value="monthly">Aylık</option>
                                <option value="yearly">Yıllık</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="payment_method" class="form-label">Ödeme Yöntemi</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                <option value="bank_transfer">Havale/EFT</option>
                                <option value="credit_card">Kredi Kartı</option>
                                <option value="cash">Nakit</option>
                                <option value="other">Diğer</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Mesaj/Not</label>
                        <textarea class="form-control" id="message" name="message" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="anonymous" name="anonymous">
                            <label class="form-check-label" for="anonymous">Anonim bağış</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Bağış Kaydı Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Donation Modal -->
<div class="modal fade" id="editDonationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bağış Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="form_type" value="edit_donation">
                <input type="hidden" name="donation_id" id="edit_donation_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Bağışçı Adı</label>
                        <input type="text" class="form-control" name="donor_name" id="edit_donor_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Miktar</label>
                        <input type="number" class="form-control" name="amount" id="edit_amount" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" class="form-control" name="category" id="edit_category">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Durum</label>
                        <select class="form-select" name="status" id="edit_status">
                            <option value="pending">Beklemede</option>
                            <option value="completed">Tamamlandı</option>
                            <option value="cancelled">İptal Edildi</option>
                        </select>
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

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageModalLabel">Bağışçı Mesajı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="donationMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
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
                if (sidebar) sidebar.classList.toggle('active');
            } else {
                if (sidebar) sidebar.classList.toggle('collapsed');
                if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                if (topbar) topbar.classList.toggle('sidebar-collapsed');
                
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
        
        document.addEventListener('click', function() {
            userDropdown.classList.remove('show');
        });
    }

    function showMessage(message) {
        document.getElementById('donationMessage').textContent = message;
        const modal = new bootstrap.Modal(document.getElementById('messageModal'));
        modal.show();
    }

    // Anonymous checkbox handler
    const anonCheckbox = document.getElementById('anonymous');
    if (anonCheckbox) {
        anonCheckbox.addEventListener('change', function() {
            const donorName = document.getElementById('donor_name');
            const donorEmail = document.getElementById('donor_email');
            const donorPhone = document.getElementById('donor_phone');
            
            if (this.checked) {
                donorName.value = 'Anonim';
                donorName.readOnly = true;
                donorEmail.readOnly = true;
                donorPhone.readOnly = true;
            } else {
                if (donorName.value === 'Anonim') {
                    donorName.value = '';
                }
                donorName.readOnly = false;
                donorEmail.readOnly = false;
                donorPhone.readOnly = false;
            }
        });
    }

    // Bulk Actions
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.donation-checkbox');
    const bulkActions = document.getElementById('bulkActions');

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkActions();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkActions);
    });

    function updateBulkActions() {
        const checked = document.querySelectorAll('.donation-checkbox:checked').length;
        if (checked > 0) {
            bulkActions.classList.remove('d-none');
        } else {
            bulkActions.classList.add('d-none');
        }
    }

    window.submitBulk = function(action) {
        if (confirm('Seçili kayıtlar üzerinde bu işlemi yapmak istediğinize emin misiniz?')) {
            document.getElementById('bulkActionType').value = action;
            document.getElementById('bulkForm').submit();
        }
    };

    // Edit Modal
    document.querySelectorAll('.edit-donation-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_donation_id').value = this.dataset.id;
            document.getElementById('edit_donor_name').value = this.dataset.name;
            document.getElementById('edit_amount').value = this.dataset.amount;
            document.getElementById('edit_category').value = this.dataset.category;
            document.getElementById('edit_status').value = this.dataset.status;
            
            new bootstrap.Modal(document.getElementById('editDonationModal')).show();
        });
    });
</script>
</body>
</html>
