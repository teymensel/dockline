<?php
session_start();
if(!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği - Yönetim Paneli</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f1c40f;
            --danger-color: #e74c3c;
            --gray-dark: #2c3e50;
            --gray-light: #ecf0f1;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f6fa;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 250px;
            background: var(--primary-color);
            color: white;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            width: 120px;
            margin-bottom: 10px;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 10px 20px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .nav-item:hover {
            background: var(--secondary-color);
        }

        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Top Bar Styles */
        .topbar {
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            height: 60px;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            padding: 0 20px;
            z-index: 999;
        }

        .toggle-sidebar {
            font-size: 20px;
            cursor: pointer;
            margin-right: 20px;
        }

        .user-info {
            margin-left: auto;
            display: flex;
            align-items: center;
        }

        .user-info img {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            margin-right: 10px;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            padding: 80px 20px 20px;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #666;
            margin: 0;
        }

        .quick-actions {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .action-btn {
            padding: 15px;
            border: none;
            border-radius: 5px;
            background: var(--accent-color);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn i {
            margin-right: 10px;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }

        .content-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .alert-section {
            margin-bottom: 30px;
        }

        .system-alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .system-alert i {
            margin-right: 10px;
            font-size: 20px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-250px);
            }
            
            .main-content {
                margin-left: 0;
            }

            .topbar {
                left: 0;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content.active {
                margin-left: 250px;
            }
        }
                :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f1c40f;
            --danger-color: #e74c3c;
            --gray-dark: #2c3e50;
            --gray-light: #ecf0f1;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f6fa;
        }

        /* Custom Scrollbar Styles */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--accent-color);
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-color);
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 250px;
            background: var(--primary-color);
            color: white;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }

        .sidebar.collapsed {
            width: 60px;
        }

        .sidebar.collapsed .nav-item span,
        .sidebar.collapsed .sidebar-header h5 {
            display: none;
        }

        .sidebar.collapsed .sidebar-header img {
            width: 40px;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            width: 120px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            background: var(--secondary-color);
            border-left: 3px solid var(--accent-color);
        }

        .nav-item.active {
            background: var(--secondary-color);
            border-left: 3px solid var(--accent-color);
        }

        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Top Bar Styles */
        .topbar {
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            height: 60px;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            padding: 0 20px;
            z-index: 999;
            transition: all 0.3s ease;
        }

        .topbar.sidebar-collapsed {
            left: 60px;
        }

        .toggle-sidebar {
            font-size: 20px;
            cursor: pointer;
            margin-right: 20px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .toggle-sidebar:hover {
            background: var(--gray-light);
        }

        .user-info {
            margin-left: auto;
            position: relative;
            cursor: pointer;
        }

        .user-info-content {
            display: flex;
            align-items: center;
            padding: 8px;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .user-info-content:hover {
            background: var(--gray-light);
        }

        .user-info img {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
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
            transition: all 0.3s ease;
        }

        .user-dropdown-item:hover {
            background: var(--gray-light);
        }

        .user-dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            padding: 80px 20px 20px;
            transition: all 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 60px;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-250px);
            }
            
            .sidebar.collapsed {
                transform: translateX(-60px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.sidebar-collapsed {
                margin-left: 0;
            }

            .topbar {
                left: 0;
            }

            .topbar.sidebar-collapsed {
                left: 0;
            }
        }

        @media (max-width: 576px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }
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
    color: var(--gray-dark);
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
    background: white;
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

.dropdown-item {
    padding: 10px 15px;
    display: flex;
    align-items: center;
    color: var(--gray-dark);
    text-decoration: none;
    transition: all 0.3s ease;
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

/* Responsive Adjustments */
@media (max-width: 992px) {
    .top-menu {
        display: none;
    }
    
    .topbar .toggle-sidebar {
        margin-right: auto;
    }
}
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/system/image/logo.jpg" alt="Dernek Logo">
            <h5>Yönetim Paneli</h5>
        </div>
        <div class="nav-menu">
            <div class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-cog"></i>
                <span>Site Ayarları</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-users"></i>
                <span>Üye Yönetimi</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-newspaper"></i>
                <span>İçerik Yönetimi</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Etkinlikler</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-project-diagram"></i>
                <span>Projeler</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-images"></i>
                <span>Galeri</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-hand-holding-heart"></i>
                <span>Bağışlar</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-clock"></i>
                <span>Cron Ayarları</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-bell"></i>
                <span>Bildirimler</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Raporlar</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-user-shield"></i>
                <span>Yönetici Ayarları</span>
            </div>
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
        
        <div class="menu-item dropdown">
            <a href="#" class="menu-link">
                Yardım <i class="fas fa-chevron-down ms-1"></i>
            </a>
            <div class="menu-dropdown">
                <a href="#" class="dropdown-item">
                    <i class="fas fa-book"></i> Kullanım Kılavuzu
                </a>
                <a href="#" class="dropdown-item">
                    <i class="fas fa-question-circle"></i> SSS
                </a>
                <a href="destekal.php" class="dropdown-item">
                    <i class="fas fa-headset"></i> Destek Al
                </a>
            </div>
        </div>
    </div>

    <div class="user-info">
        <div class="user-info-content">
            <img src="https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png" alt="Admin">
            <span>Admin</span>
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
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <h2 class="mb-4">Destek Sistemi</h2>

            <!-- Yeni Destek Talebi Butonu -->
            <div class="text-end mb-4">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                    <i class="fas fa-plus"></i> Yeni Destek Bileti Oluştur
                </button>
            </div>

            <!-- Destek Talepleri Listesi -->
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Destek Taleplerim</h5>
                    <div id="ticketList">
                        <!-- Biletler burada dinamik olarak yüklenecek -->
                        <div class="ticket-card card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">Örnek Destek Talebi</h6>
                                    <span class="ticket-status open">Açık</span>
                                </div>
                                <p class="card-text mt-2">Bu bir örnek destek talebidir.</p>
                                <small class="text-muted">Oluşturulma Tarihi: 01/01/2023</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Yeni Destek Talebi Modal -->
    <div class="modal fade" id="newTicketModal" tabindex="-1" aria-labelledby="newTicketModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newTicketModalLabel">Yeni Destek Bileti Oluştur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="ticketForm">
                        <div class="mb-3">
                            <label for="subject" class="form-label">Konu</label>
                            <input type="text" class="form-control" id="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Mesaj</label>
                            <textarea class="form-control" id="message" rows="5" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" form="ticketForm" class="btn btn-primary">Gönder</button>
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
            sidebar.classList.toggle('active');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');
            topbar.classList.toggle('sidebar-collapsed');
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

        // Previous JavaScript code remains the same
    </script>
<script>
        // Sidebar Toggle
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.main-content').classList.toggle('active');
            document.querySelector('.topbar').classList.toggle('active');
        });

        // Navigation Active State
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                navItems.forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Real-time Clock Update
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('tr-TR');
            document.querySelector('.user-info').setAttribute('title', timeString);
        }
        setInterval(updateClock, 1000);

        // Chart.js Integration for Statistics
        document.addEventListener('DOMContentLoaded', function() {
            // Üye İstatistikleri Grafiği
            if(document.getElementById('memberStats')) {
                new Chart(document.getElementById('memberStats'), {
                    type: 'line',
                    data: {
                        labels: ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran'],
                        datasets: [{
                            label: 'Yeni Üyeler',
                            data: [65, 59, 80, 81, 56, 55],
                            borderColor: '#3498db',
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        });

        // Notification System
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} alert-dismissible fade show`;
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.alert-section').appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        // Example: Check System Updates
        function checkSystemUpdates() {
            // Simulate system check
            setTimeout(() => {
                showNotification('Sistem güncellemesi mevcut!', 'warning');
            }, 3000);
        }

        // Example: Monitor Server Status
        function monitorServerStatus() {
            const statusIndicators = document.querySelectorAll('.status-item .badge');
            setInterval(() => {
                statusIndicators.forEach(indicator => {
                    // Simulate status check
                    const random = Math.random();
                    if(random > 0.95) {
                        indicator.className = 'badge bg-warning';
                        indicator.textContent = 'Uyarı';
                        showNotification('Sunucu yükü yüksek!', 'warning');
                    }
                });
            }, 30000);
        }

        // Initialize Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Search Functionality
        const searchInput = document.querySelector('.search-input');
        if(searchInput) {
            searchInput.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const navItems = document.querySelectorAll('.nav-item');
                
                navItems.forEach(item => {
                    const text = item.textContent.toLowerCase();
                    if(text.includes(searchTerm)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        // Form Validation
        function validateForm(formId) {
            const form = document.getElementById(formId);
            if(!form) return;

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                let isValid = true;
                const requiredFields = form.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    if(!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });

                if(isValid) {
                    // Form submission logic here
                    showNotification('Form başarıyla gönderildi!', 'success');
                    form.reset();
                } else {
                    showNotification('Lütfen tüm zorunlu alanları doldurun!', 'danger');
                }
            });
        }

        // Initialize Components
        document.addEventListener('DOMContentLoaded', function() {
            checkSystemUpdates();
            monitorServerStatus();
            validateForm('settingsForm');
        });

        // Responsive Table Handling
        const tables = document.querySelectorAll('.table-responsive');
        tables.forEach(table => {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-wrapper';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);

            if(table.scrollWidth > wrapper.clientWidth) {
                wrapper.classList.add('has-scroll');
            }
        });

        // Dark Mode Toggle
        const darkModeToggle = document.querySelector('.dark-mode-toggle');
        if(darkModeToggle) {
            darkModeToggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
            });

            // Check saved preference
            if(localStorage.getItem('darkMode') === 'true') {
                document.body.classList.add('dark-mode');
            }
        }
    </script>