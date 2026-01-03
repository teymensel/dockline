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

// Mevcut sayfanın adını al (Menüde aktif class'ı için gerekli)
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
    $name = $row["name"];
    $admin_role = $row["admin_role"];
    $theme = isset($row["theme"]) ? $row["theme"] : "light";
    $profile_image = isset($row["profile_image"]) ? $row["profile_image"] : "";
} else {
    $name = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light"; // Default theme
    $profile_image = "";
}

// Rapor verilerini çekmek için sorgular
$total_members_sql = "SELECT COUNT(*) as total FROM members";
$total_members_result = $conn->query($total_members_sql);
$total_members = $total_members_result->fetch_assoc()['total'] ?? 0;

$total_donations_sql = "SELECT SUM(amount) as total FROM donations";
$total_donations_result = $conn->query($total_donations_sql);
$total_donations = $total_donations_result->fetch_assoc()['total'] ?? 0;

$total_projects_sql = "SELECT COUNT(*) as total FROM projects";
$total_projects_result = $conn->query($total_projects_sql);
$total_projects = $total_projects_result->fetch_assoc()['total'] ?? 0;

$total_events_sql = "SELECT COUNT(*) as total FROM events";
$total_events_result = $conn->query($total_events_sql);
$total_events = $total_events_result->fetch_assoc()['total'] ?? 0;

// Aylık bağış verileri (Örnek - son 6 ay)
$monthly_donations = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i month"));
    $month_sql = "SELECT SUM(amount) as total FROM donations WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'";
    $month_result = $conn->query($month_sql);
    $monthly_donations[date('M', strtotime("-$i month"))] = $month_result->fetch_assoc()['total'] ?? 0;
}

// Üye durumu verileri
$active_members_sql = "SELECT COUNT(*) as total FROM members WHERE status = 'active'";
$active_members_result = $conn->query($active_members_sql);
$active_members = $active_members_result->fetch_assoc()['total'] ?? 0;

$passive_members_sql = "SELECT COUNT(*) as total FROM members WHERE status = 'passive'";
$passive_members_result = $conn->query($passive_members_sql);
$passive_members = $passive_members_result->fetch_assoc()['total'] ?? 0;

$new_members_sql = "SELECT COUNT(*) as total FROM members WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$new_members_result = $conn->query($new_members_sql);
$new_members = $new_members_result->fetch_assoc()['total'] ?? 0;


?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raporlar - Yönetim Paneli</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            --muted-color: #6c757d;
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
        .card-header h5 {margin: 0; color: var(--text-color);}
        .card-body {padding: 20px;}
        
        /* Stat Cards */
        .stat-card {
            background: var(--card-bg); border-radius: var(--border-radius);
            box-shadow: var(--box-shadow); padding: 25px; transition: all var(--transition-speed) ease;
            position: relative; overflow: hidden; display: flex; flex-direction: column;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .stat-card .icon { 
            font-size: 2rem; margin-bottom: 15px; display: inline-block; padding: 15px; 
            border-radius: 12px; background: rgba(67, 97, 238, 0.1); color: var(--primary-color); 
        }
        .stat-card h3 { font-size: 1.8rem; font-weight: 700; margin-bottom: 5px; color: var(--text-color); }
        .stat-card p { color: var(--muted-color); margin: 0; font-weight: 500; }
        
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
        
        /* Dark Theme Specific Overrides */
        body.dark-theme .text-muted { color: var(--muted-color) !important; }
        body.dark-theme h1, body.dark-theme h2, body.dark-theme h3, 
        body.dark-theme h4, body.dark-theme h5, body.dark-theme h6 { color: var(--text-color) !important; }
        body.dark-theme .card-header { color: var(--text-color) !important; }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content, .main-content.sidebar-collapsed {margin-left: 0 !important;}
            .topbar, .topbar.sidebar-collapsed {left: 0 !important;}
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
    
    <div class="ms-3 d-none d-md-block">
        <h5 class="mb-0 fw-bold">Raporlar</h5>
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
    <div class="container-fluid p-0">
        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card h-100">
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h3><?php echo $total_members; ?></h3>
                        <p>Toplam Üye</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card h-100">
                    <div class="icon" style="background: rgba(76, 201, 240, 0.1); color: var(--success-color);">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div>
                        <h3>₺<?php echo number_format($total_donations, 2, ',', '.'); ?></h3>
                        <p>Toplam Bağış</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card h-100">
                    <div class="icon" style="background: rgba(247, 37, 133, 0.1); color: var(--warning-color);">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div>
                        <h3><?php echo $total_projects; ?></h3>
                        <p>Toplam Proje</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card h-100">
                    <div class="icon" style="background: rgba(255, 159, 64, 0.1); color: #ff9f40;">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h3><?php echo $total_events; ?></h3>
                        <p>Toplam Etkinlik</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Üye Durum Dağılımı</h5>
                    </div>
                    <div class="card-body">
                        <div style="position: relative; height: 300px; width: 100%;">
                            <canvas id="memberChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar me-2"></i>Aylık Bağışlar (Son 6 Ay)</h5>
                    </div>
                    <div class="card-body">
                        <div style="position: relative; height: 300px; width: 100%;">
                            <canvas id="donationChart"></canvas>
                        </div>
                    </div>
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

    // Charts
    const memberCtx = document.getElementById('memberChart');
    const donationCtx = document.getElementById('donationChart');
    
    if (memberCtx && donationCtx) {
        // Üye Durumu Grafiği
        new Chart(memberCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Aktif Üyeler', 'Pasif Üyeler', 'Yeni Üyeler (Son 30 gün)'],
                datasets: [{
                    data: [<?php echo $active_members; ?>, <?php echo $passive_members; ?>, <?php echo $new_members; ?>],
                    backgroundColor: [
                        'rgba(28, 200, 138, 0.8)',
                        'rgba(231, 74, 59, 0.8)',
                        'rgba(54, 185, 204, 0.8)'
                    ],
                    borderColor: [
                        'rgba(28, 200, 138, 1)',
                        'rgba(231, 74, 59, 1)',
                        'rgba(54, 185, 204, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: { size: 12 },
                            color: '<?php echo $theme === "dark" ? "#adb5bd" : "#666"; ?>'
                        }
                    }
                }
            }
        });

        // Bağış Grafiği
        new Chart(donationCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: [<?php echo '"' . implode('","', array_keys($monthly_donations)) . '"'; ?>],
                datasets: [{
                    label: 'Bağış Miktarı (₺)',
                    data: [<?php echo implode(',', array_values($monthly_donations)); ?>],
                    backgroundColor: 'rgba(78, 115, 223, 0.8)',
                    borderColor: 'rgba(78, 115, 223, 1)',
                    borderWidth: 2,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Bağış: ₺' + context.parsed.y.toLocaleString('tr-TR');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '<?php echo $theme === "dark" ? "#adb5bd" : "#666"; ?>',
                            callback: function(value) { return '₺' + value.toLocaleString('tr-TR'); }
                        },
                        grid: { color: '<?php echo $theme === "dark" ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)"; ?>' }
                    },
                    x: {
                        ticks: { color: '<?php echo $theme === "dark" ? "#adb5bd" : "#666"; ?>' },
                        grid: { display: false }
                    }
                }
            }
        });
    }
</script>
</body>
</html>
