<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-users me-2"></i>Üye Paneli</h5>
    </div>
    
    <div class="sidebar-user">
        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="User">
        <h6><?php echo htmlspecialchars($user['name']); ?></h6>
        <span><?php echo htmlspecialchars($user['role']); ?></span>
    </div>

    <div class="nav-menu">
        <a href="home.php" class="nav-item <?php echo $page == 'home' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Ana Sayfa</span>
        </a>
        <a href="profile.php" class="nav-item <?php echo $page == 'profile' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            <span>Profil Bilgilerim</span>
        </a>
        <a href="payments.php" class="nav-item <?php echo $page == 'payments' ? 'active' : ''; ?>">
            <i class="fas fa-wallet"></i>
            <span>Aidat & Bağış</span>
        </a>
        <a href="notifications.php" class="nav-item <?php echo $page == 'notifications' ? 'active' : ''; ?>">
            <i class="fas fa-bell"></i>
            <span>Duyurular</span>
        </a>
        <a href="requests.php" class="nav-item <?php echo $page == 'requests' ? 'active' : ''; ?>">
            <i class="fas fa-comments"></i>
            <span>Talep & Şikayet</span>
        </a>
        
        <div style="margin-top: 20px; border-top: 1px solid rgba(0,0,0,0.05); margin-bottom: 10px;"></div>
        
        <a href="../index.php" class="nav-item">
            <i class="fas fa-globe"></i>
            <span>Siteye Dön</span>
        </a>
        <a href="../logout.php" class="nav-item text-danger">
            <i class="fas fa-sign-out-alt"></i>
            <span>Çıkış Yap</span>
        </a>
    </div>
</div>

<!-- Topbar -->
<div class="topbar" id="topbar">
    <div class="toggle-sidebar" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </div>
    
    <div class="topbar-right">
        <div class="theme-toggle" id="themeToggle" title="Temayı Değiştir">
            <i class="fas fa-moon"></i>
        </div>
        <div class="notification-icon">
            <i class="far fa-bell"></i>
            <span class="notification-badge"></span>
        </div>
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--text-color);">
                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="User" width="32" height="32" class="rounded-circle me-2" style="object-fit: cover;">
                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-end text-small shadow" aria-labelledby="dropdownUser1">
                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Ayarlar</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Çıkış</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- Main Content Wrapper -->
<div class="main-content" id="mainContent">
    <div class="container-fluid">
