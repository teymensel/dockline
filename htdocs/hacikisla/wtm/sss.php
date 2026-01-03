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
/* SSS Sayfası Stil Güncellemeleri */
.search-faq {
    position: relative;
    margin-bottom: 2rem;
    max-width: 600px;
}

.search-faq input {
    width: 100%;
    padding: 1rem 1rem 1rem 3rem;
    border: 2px solid var(--gray-light);
    border-radius: 50px;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: white;
}

.search-faq input:focus {
    outline: none;
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.search-faq i {
    position: absolute;
    left: 1.2rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-dark);
    opacity: 0.5;
}

.faq-category {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    margin-bottom: 2rem;
    overflow: hidden;
}

.faq-category-header {
    background: var(--primary-color);
    color: white;
    padding: 1.2rem 1.5rem;
    font-size: 1.1rem;
    font-weight: 600;
    display: flex;
    align-items: center;
}

.faq-category-header i {
    margin-right: 0.8rem;
    font-size: 1.2rem;
}

.faq-item {
    border-bottom: 1px solid var(--gray-light);
}

.faq-item:last-child {
    border-bottom: none;
}

.faq-question {
    padding: 1.2rem 1.5rem;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
}

.faq-question:hover {
    background: rgba(52, 152, 219, 0.05);
}

.faq-question i {
    transition: transform 0.3s ease;
}

.faq-item.active .faq-question i {
    transform: rotate(180deg);
}

.faq-answer {
    padding: 0;
    max-height: 0;
    overflow: hidden;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.faq-item.active .faq-answer {
    padding: 1.5rem;
    max-height: 1000px;
}

.tags {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.tag {
    background: var(--accent-color);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 50px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.tag:hover {
    background: var(--primary-color);
    transform: translateY(-1px);
}

.solution-steps {
    padding-left: 1.2rem;
    margin: 1rem 0;
}

.solution-steps li {
    margin-bottom: 0.5rem;
    position: relative;
    padding-left: 0.5rem;
}

.error-code {
    background: #2c3e50;
    color: #ecf0f1;
    padding: 1rem;
    border-radius: 6px;
    font-family: monospace;
    margin: 1rem 0;
}

/* Responsive Düzenlemeler */
@media (max-width: 768px) {
    .search-faq {
        max-width: 100%;
    }
    
    .faq-category-header {
        padding: 1rem;
    }
    
    .faq-question,
    .faq-item.active .faq-answer {
        padding: 1rem;
    }
}

/* Animasyonlar */
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.faq-item.active .faq-answer {
    animation: slideDown 0.3s ease forwards;
}
/* Aktif etiket stilleri */
.tag.active {
    background: var(--primary-color);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Aktif filtreler bölümü */
.active-filters {
    padding: 0.5rem 0;
}

.active-filters .badge {
    padding: 0.5rem 0.8rem;
    font-size: 0.85rem;
    font-weight: normal;
    cursor: pointer;
}

.active-filters .badge i {
    cursor: pointer;
}

.active-filters .badge:hover {
    opacity: 0.9;
}

/* Sonuç bulunamadı mesajı */
#noResultsMessage {
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Arama kutusu geliştirmeleri */
.search-faq input:focus + i {
    color: var(--accent-color);
}

.search-faq input::placeholder {
    color: #999;
    font-size: 0.9rem;
}

/* Arama önerileri */
.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin-top: 5px;
    display: none;
    z-index: 1000;
}

.search-suggestions.show {
    display: block;
    animation: slideDown 0.3s ease;
}
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/system/image/logo-png.png" alt="Dernek Logo">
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
            <a href="https://www.hacikislakoyu.org/wtm/" class="menu-link">Anasayfa</a>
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
                <a href="sss.php" class="dropdown-item">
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
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="mb-4">Sık Sorulan Sorular</h2>
                    
                    <div class="search-faq">
                        <i class="fas fa-search"></i>
                        <input type="text" id="faqSearch" placeholder="Soru veya anahtar kelime ile arayın...">
                    </div>

                    <div class="faq-section">
                        <!-- Sistem Yönetimi -->
                        <div class="faq-category">
                            <div class="faq-category-header">
                                <i class="fas fa-cogs me-2"></i>Sistem Yönetimi
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    Yönetim paneline giremiyorum. Ne yapmalıyım?
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <div class="tags mb-2">
                                        <span class="tag">Giriş Problemi</span>
                                        <span class="tag">Hata Kodu: ERR_LOGIN_001</span>
                                    </div>
                                    <p>Bu sorun genellikle aşağıdaki nedenlerden kaynaklanır:</p>
                                    <ul class="solution-steps">
                                        <li>Oturum süreniz dolmuş olabilir</li>
                                        <li>Tarayıcı önbelleği sorun yaratıyor olabilir</li>
                                        <li>Yanlış giriş bilgileri kullanıyor olabilirsiniz</li>
                                    </ul>
                                    <p><strong>Çözüm:</strong></p>
                                    <ol>
                                        <li>Tarayıcınızın önbelleğini temizleyin</li>
                                        <li>Çerezleri temizleyin</li>
                                        <li>Sayfayı yeniden yükleyin</li>
                                        <li>Şifrenizi sıfırlama seçeneğini kullanın</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">
                                    Veritabanı bağlantı hatası alıyorum
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <div class="tags mb-2">
                                        <span class="tag">Veritabanı</span>
                                        <span class="tag">Hata Kodu: ERR_DB_001</span>
                                    </div>
                                    <p>Veritabanı bağlantı hatası genellikle şu durumlarda ortaya çıkar:</p>
                                    <div class="error-code">
                                        Error: Could not connect to MySQL server
                                    </div>
                                    <ul class="solution-steps">
                                        <li>config.php dosyasındaki veritabanı bilgilerini kontrol edin</li>
                                        <li>MySQL servisinin çalıştığından emin olun</li>
                                        <li>Firewall ayarlarını kontrol edin</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- İçerik Yönetimi -->
                        <div class="faq-category">
                            <div class="faq-category-header">
                                <i class="fas fa-file-alt me-2"></i>İçerik Yönetimi
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    Resim yüklerken "Dosya boyutu çok büyük" hatası
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <div class="tags mb-2">
                                        <span class="tag">Medya Yükleme</span>
                                        <span class="tag">Hata Kodu: ERR_UPLOAD_001</span>
                                    </div>
                                    <p>Maksimum dosya yükleme boyutu: 5MB</p>
                                    <p><strong>Çözüm önerileri:</strong></p>
                                    <ul class="solution-steps">
                                        <li>Resmi bir görüntü düzenleme programıyla küçültün</li>
                                        <li>Online görüntü sıkıştırma araçları kullanın</li>
                                        <li>Resmi daha düşük çözünürlükte kaydedin</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Üye Yönetimi -->
                        <div class="faq-category">
                            <div class="faq-category-header">
                                <i class="fas fa-users me-2"></i>Üye Yönetimi
                            </div>
                            
                            <div class="faq-item">
                                <div class="faq-question">
                                    Toplu üye verisi nasıl yüklenir?
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                                <div class="faq-answer">
                                    <div class="tags mb-2">
                                        <span class="tag">Veri İçe Aktarma</span>
                                        <span class="tag">Excel</span>
                                    </div>
                                    <p>Excel dosyanızın aşağıdaki formatta olması gerekir:</p>
                                    <div class="error-code">
                                        ad,soyad,email,telefon,adres
                                    </div>
                                    <p><strong>İçe aktarma adımları:</strong></p>
                                    <ul class="solution-steps">
                                        <li>Excel dosyanızı CSV formatında kaydedin</li>
                                        <li>"Üyeler > Toplu İçe Aktar" menüsüne gidin</li>
                                        <li>CSV dosyanızı seçin ve yükleyin</li>
                                        <li>Eşleştirmeleri kontrol edin ve onaylayın</li>
                                    </ul>
                                </div>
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
        <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // FAQ Item Toggle
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const item = question.parentElement;
                const isActive = item.classList.contains('active');
                
                // Close all other items
                document.querySelectorAll('.faq-item').forEach(otherItem => {
                    if (otherItem !== item) {
                        otherItem.classList.remove('active');
                    }
                });
                
                // Toggle current item
                item.classList.toggle('active');
            });
        });

        // FAQ Search
        const searchFaq = document.getElementById('faqSearch');
        searchFaq.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            
            document.querySelectorAll('.faq-item').forEach(item => {
                const question = item.querySelector('.faq-question').textContent.toLowerCase();
                const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = '';
                    // Find parent category and show it
                    const category = item.closest('.faq-category');
                    if (category) {
                        category.style.display = '';
                    }
                } else {
                    item.style.display = 'none';
                }
            });

            // Hide empty categories
            document.querySelectorAll('.faq-category').forEach(category => {
                const visibleItems = category.querySelectorAll('.faq-item[style=""]').length;
                if (visibleItems === 0) {
                    category.style.display = 'none';
                }
            });
        });

        // Add smooth scrolling to tags
        document.querySelectorAll('.tag').forEach(tag => {
            tag.addEventListener('click', (e) => {
                e.stopPropagation();
                searchFaq.value = tag.textContent;
                searchFaq.dispatchEvent(new Event('input'));
            });
        });
    </script>
    <script>
        // FAQ Arama ve Filtreleme Fonksiyonları
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('faqSearch');
    const faqItems = document.querySelectorAll('.faq-item');
    const faqCategories = document.querySelectorAll('.faq-category');
    let activeFilters = new Set();

    // Arama fonksiyonu
    function searchFAQs(searchTerm) {
        searchTerm = searchTerm.toLowerCase().trim();
        let hasResults = false;

        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question').textContent.toLowerCase();
            const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
            const tags = Array.from(item.querySelectorAll('.tag')).map(tag => tag.textContent.toLowerCase());
            
            // Arama terimi soru, cevap veya etiketlerde var mı kontrol et
            const matchesSearch = searchTerm === '' || 
                question.includes(searchTerm) || 
                answer.includes(searchTerm) || 
                tags.some(tag => tag.includes(searchTerm));

            // Aktif filtrelerle eşleşiyor mu kontrol et
            const matchesFilters = activeFilters.size === 0 || 
                tags.some(tag => activeFilters.has(tag));

            // Hem arama hem de filtrelerle eşleşiyorsa göster
            if (matchesSearch && matchesFilters) {
                item.style.display = '';
                hasResults = true;
            } else {
                item.style.display = 'none';
            }
        });

        // Kategorileri güncelle
        updateCategories();
        
        // Sonuç bulunamadı mesajını göster/gizle
        updateNoResultsMessage(hasResults);
    }

    // Kategorileri güncelle
    function updateCategories() {
        faqCategories.forEach(category => {
            const visibleItems = category.querySelectorAll('.faq-item[style="display: "]').length;
            if (visibleItems === 0) {
                category.style.display = 'none';
            } else {
                category.style.display = '';
            }
        });
    }

    // Sonuç bulunamadı mesajı
    function updateNoResultsMessage(hasResults) {
        let noResultsMsg = document.getElementById('noResultsMessage');
        if (!hasResults) {
            if (!noResultsMsg) {
                noResultsMsg = document.createElement('div');
                noResultsMsg.id = 'noResultsMessage';
                noResultsMsg.className = 'alert alert-info mt-3';
                noResultsMsg.innerHTML = `
                    <i class="fas fa-info-circle me-2"></i>
                    Aramanızla eşleşen sonuç bulunamadı. Lütfen farklı bir arama terimi deneyin.
                `;
                searchInput.parentNode.after(noResultsMsg);
            }
        } else if (noResultsMsg) {
            noResultsMsg.remove();
        }
    }

    // Etiket filtreleme
    function handleTagClick(e) {
        if (e.target.classList.contains('tag')) {
            e.preventDefault();
            e.stopPropagation();
            
            const tagText = e.target.textContent.toLowerCase();
            
            // Etiket zaten aktifse kaldır, değilse ekle
            if (activeFilters.has(tagText)) {
                activeFilters.delete(tagText);
                e.target.classList.remove('active');
            } else {
                activeFilters.add(tagText);
                e.target.classList.add('active');
            }
            
            // Aramayı güncelle
            searchFAQs(searchInput.value);
            
            // Aktif filtreleri göster
            updateActiveFilters();
        }
    }

    // Aktif filtreleri göster
    function updateActiveFilters() {
        let activeFiltersContainer = document.getElementById('activeFilters');
        if (!activeFiltersContainer) {
            activeFiltersContainer = document.createElement('div');
            activeFiltersContainer.id = 'activeFilters';
            activeFiltersContainer.className = 'active-filters mt-3';
            searchInput.parentNode.after(activeFiltersContainer);
        }

        if (activeFilters.size > 0) {
            activeFiltersContainer.innerHTML = `
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <small class="text-muted">Aktif filtreler:</small>
                    ${Array.from(activeFilters).map(filter => `
                        <span class="badge bg-primary">
                            ${filter}
                            <i class="fas fa-times ms-1" data-filter="${filter}"></i>
                        </span>
                    `).join('')}
                    <button class="btn btn-sm btn-outline-secondary" id="clearFilters">
                        Filtreleri Temizle
                    </button>
                </div>
            `;
        } else {
            activeFiltersContainer.innerHTML = '';
        }
    }

    // Event Listeners
    searchInput.addEventListener('input', debounce(function(e) {
        searchFAQs(e.target.value);
    }, 300));

    document.addEventListener('click', function(e) {
        // Etiket tıklamaları
        if (e.target.classList.contains('tag')) {
            handleTagClick(e);
        }
        
        // Filtre kaldırma
        if (e.target.classList.contains('fa-times')) {
            const filter = e.target.dataset.filter;
            activeFilters.delete(filter);
            searchFAQs(searchInput.value);
            updateActiveFilters();
        }
        
        // Tüm filtreleri temizle
        if (e.target.id === 'clearFilters') {
            activeFilters.clear();
            document.querySelectorAll('.tag.active').forEach(tag => {
                tag.classList.remove('active');
            });
            searchFAQs(searchInput.value);
            updateActiveFilters();
        }
    });

    // Debounce fonksiyonu
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
});
    </script>