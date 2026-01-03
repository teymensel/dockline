<?php
// Config dosyasını dahil et
$config = require 'config.php';

// Veritabanı bağlantısını dahil et
require 'database.php';
date_default_timezone_set('Europe/Istanbul');

// Veritabanı sorgularında hata kontrolü
function safeQuery($conn, $query) {
    try {
        $result = $conn->query($query);
        if (!$result) {
            error_log("Query error: " . $conn->error);
            return false;
        }
        return $result;
    } catch (Exception $e) {
        error_log("Database error: " . $e->getMessage());
        return false;
    }
}

// Güvenli veri çekme fonksiyonu
function fetchData($conn, $query, $fetchAll = false) {
    $result = safeQuery($conn, $query);
    if (!$result) {
        return $fetchAll ? [] : null;
    }
    
    if ($fetchAll) {
        return $result->fetch_all(MYSQLI_ASSOC);
    } else {
        return $result->fetch_assoc();
    }
}

// Veritabanından verileri çek
$site = fetchData($conn, "SELECT * FROM site LIMIT 1");
$contact = fetchData($conn, "SELECT * FROM contact LIMIT 1");
$social_media = fetchData($conn, "SELECT * FROM social_media", true);
$president = fetchData($conn, "SELECT * FROM president LIMIT 1");
$whatsapp = fetchData($conn, "SELECT * FROM whatsapp LIMIT 1");

// Quick links
$quickLinksQuery = "SELECT * FROM quick_links";
$activeCheck = safeQuery($conn, "SHOW COLUMNS FROM quick_links LIKE 'active'");
if ($activeCheck && $activeCheck->num_rows > 0) {
    $quickLinksQuery .= " WHERE active = 1";
}
$priorityCheck = safeQuery($conn, "SHOW COLUMNS FROM quick_links LIKE 'priority'");
if ($priorityCheck && $priorityCheck->num_rows > 0) {
    $quickLinksQuery .= " ORDER BY priority ASC";
} else {
    $quickLinksQuery .= " ORDER BY id ASC";
}
$quick_links = fetchData($conn, $quickLinksQuery, true);

// Navigation
$navigationQuery = "SELECT * FROM navigation";
$navActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM navigation LIKE 'active'");
if ($navActiveCheck && $navActiveCheck->num_rows > 0) {
    $navigationQuery .= " WHERE active = 1";
}
$navPriorityCheck = safeQuery($conn, "SHOW COLUMNS FROM navigation LIKE 'priority'");
if ($navPriorityCheck && $navPriorityCheck->num_rows > 0) {
    $navigationQuery .= " ORDER BY priority ASC";
} else {
    $navigationQuery .= " ORDER BY id ASC";
}
$navigation = fetchData($conn, $navigationQuery, true);

// Default theme colors
$defaultTheme = [
    'primary' => '#034f84',
    'primary_light' => '#0469b3',
    'primary_dark' => '#023a61',
    'secondary' => '#92a8d1',
    'secondary_light' => '#b3c2e0',
    'secondary_dark' => '#718dc2',
    'accent' => '#f7786b',
    'accent_light' => '#ff9286',
    'accent_dark' => '#e55d50',
    'dark' => '#343a40',
    'light' => '#f8f9fa',
    'primary_text' => '#ffffff',
    'secondary_text' => '#ffffff',
    'accent_text' => '#ffffff'
];

$theme = $defaultTheme;

// Renk fonksiyonları
function adjustBrightness($hex, $steps) {
    if (strlen($hex) == 4) {
        $r = hexdec(substr($hex, 1, 1).substr($hex, 1, 1));
        $g = hexdec(substr($hex, 2, 1).substr($hex, 2, 1));
        $b = hexdec(substr($hex, 3, 1).substr($hex, 3, 1));
    } else {
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
    }
    $r = max(0, min(255, $r + $steps * 2.55));
    $g = max(0, min(255, $g + $steps * 2.55));
    $b = max(0, min(255, $b + $steps * 2.55));
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

function getContrastColor($hexColor) {
    if (strlen($hexColor) == 4) {
        $r = hexdec(substr($hexColor, 1, 1).substr($hexColor, 1, 1));
        $g = hexdec(substr($hexColor, 2, 1).substr($hexColor, 2, 1));
        $b = hexdec(substr($hexColor, 3, 1).substr($hexColor, 3, 1));
    } else {
        $r = hexdec(substr($hexColor, 1, 2));
        $g = hexdec(substr($hexColor, 3, 2));
        $b = hexdec(substr($hexColor, 5, 2));
    }
    $brightness = 0.299 * $r + 0.587 * $g + 0.114 * $b;
    return ($brightness > 128) ? '#000000' : '#ffffff';
}

// Sayfa bilgileri
$pageTitle = isset($site['title']) && !empty($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği';
$pageDescription = isset($site['description']) && !empty($site['description']) ? htmlspecialchars($site['description']) : 'Hacıkışla Köyü Derneği resmi web sitesi';
$pageKeywords = isset($site['keywords']) && !empty($site['keywords']) ? htmlspecialchars($site['keywords']) : 'dernek, köy, yardım, dayanışma, hacıkışla';
$pageAuthor = isset($site['author']) && !empty($site['author']) ? htmlspecialchars($site['author']) : 'Dernek Yönetimi';
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? htmlspecialchars($site['favicon']) : '/system/image/logo-png.png';
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? htmlspecialchars($site['logo']) : '/system/image/logo-png.png';
$pageCopyright = isset($site['copyright']) && !empty($site['copyright']) ? htmlspecialchars($site['copyright']) : '© ' . date('Y') . ' Hacıkışla Köyü Derneği. Tüm Hakları Saklıdır.';
$pageLang = isset($site['lang']) && !empty($site['lang']) ? htmlspecialchars($site['lang']) : 'tr';

// Base Path ayarı
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

// Logo ve Favicon yolunu düzelt
if (!empty($basePath) && strpos($pageLogo, '/') === 0 && strpos($pageLogo, $basePath) !== 0) {
    $pageLogo = $basePath . $pageLogo;
}
if (!empty($basePath) && strpos($pageFavicon, '/') === 0 && strpos($pageFavicon, $basePath) !== 0) {
    $pageFavicon = $basePath . $pageFavicon;
}

// RGB değerlerini hesapla
function hexToRgb($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $r = hexdec($hex[0].$hex[0]);
        $g = hexdec($hex[1].$hex[1]);
        $b = hexdec($hex[2].$hex[2]);
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    return "$r, $g, $b";
}

$primaryRgb = hexToRgb($theme['primary']);
$secondaryRgb = hexToRgb($theme['secondary']);
$accentRgb = hexToRgb($theme['accent']);
$darkRgb = hexToRgb($theme['dark']);
$lightRgb = hexToRgb($theme['light']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <!-- SEO Meta Tags -->
    <title>Dernek Tüzüğü - <?php echo $pageTitle; ?></title>
    <meta name="description" content="Hacıkışla Köyü Derneği tüzüğü, derneğin amaçları, faaliyet alanları, üyelik koşulları ve yönetim yapısı hakkında bilgiler içerir.">
    <meta name="keywords" content="hacıkışla, dernek tüzüğü, dernek amaçları, üyelik koşulları, yönetim kurulu, genel kurul">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="Dernek Tüzüğü - <?php echo $pageTitle; ?>">
    <meta property="og:description" content="Hacıkışla Köyü Derneği tüzüğü, derneğin amaçları, faaliyet alanları, üyelik koşulları ve yönetim yapısı hakkında bilgiler içerir.">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="Dernek Tüzüğü - <?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="Hacıkışla Köyü Derneği tüzüğü, derneğin amaçları, faaliyet alanları, üyelik koşulları ve yönetim yapısı hakkında bilgiler içerir.">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/twitter-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $basePath; ?>/assets/images/apple-touch-icon.png">
    <!-- Preload Critical Resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" as="style">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        :root {
           /* Primary Colors */
            --primary: <?php echo $theme['primary']; ?>;
            --primary-light: <?php echo $theme['primary_light']; ?>;
            --primary-dark: <?php echo $theme['primary_dark']; ?>;
            --primary-text: #ffffff;
            
            /* Secondary Colors */
            --secondary: <?php echo $theme['secondary']; ?>;
            --secondary-light: <?php echo $theme['secondary_light']; ?>;
            --secondary-dark: <?php echo $theme['secondary_dark']; ?>;
            
            /* Modern Palette */
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--primary), var(--primary-dark));
            --gradient-glow: radial-gradient(circle at center, rgba(<?php echo $primaryRgb; ?>, 0.15), transparent 70%);
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-primary: 0 10px 25px -5px rgba(<?php echo $primaryRgb; ?>, 0.4);
            
            /* Radius */
            --radius-sm: 0.375rem;
            --radius: 0.5rem;
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --radius-xl: 1.5rem;
            --radius-2xl: 2rem;
            
            /* Fonts */
            --font-heading: 'Outfit', sans-serif;
            --font-body: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-body);
            color: var(--text-main);
            line-height: 1.6;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-heading);
            font-weight: 700;
            line-height: 1.2;
            color: var(--text-main);
        }

        a {
            text-decoration: none;
            transition: all 0.3s ease;
        }

        /* Modern Glass Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            padding: 1rem 0;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .navbar.scrolled {
            padding: 0.75rem 0;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: var(--shadow-md);
        }

        .navbar-brand {
            font-family: var(--font-heading);
            font-weight: 800;
            color: var(--primary);
            font-size: 1.5rem;
            letter-spacing: -0.02em;
        }

        .nav-link {
            font-weight: 600;
            color: var(--text-secondary);
            padding: 0.5rem 1rem !important;
            border-radius: var(--radius-md);
            margin: 0 0.25rem;
        }

        .nav-link:hover, .nav-link.active {
            color: var(--primary);
            background: rgba(var(--primary-rgb), 0.05);
        }

        .btn-modern {
            padding: 0.875rem 2rem;
            border-radius: var(--radius-full, 50px);
            font-weight: 600;
            letter-spacing: 0.01em;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-modern-primary {
            background: var(--gradient-primary);
            color: white;
            border: none;
            box-shadow: var(--shadow-primary);
        }

        .btn-modern-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(var(--primary-rgb), 0.5);
            color: white;
        }

        /* Mobile Menu Fix */
        .navbar-toggler {
            border: none;
            padding: 0;
        }
        
        .navbar-toggler:focus {
            box-shadow: none;
        }

        /* Footer */
        .footer {
            background: var(--text-main);
            color: white;
            padding: 5rem 0 2rem;
            border-top-left-radius: var(--radius-2xl);
            border-top-right-radius: var(--radius-2xl);
            margin-top: 4rem;
        }

        .footer h4, .footer h5 {
            color: white !important;
        }

        .footer a {
            color: rgba(255, 255, 255, 0.7);
        }

        .footer a:hover {
            color: white;
            padding-left: 5px;
        }

        /* Page Specific Styles */
        .page-header {
            background: var(--gradient-primary);
            color: var(--primary-text);
            padding: 4rem 0;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .page-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100%;
            height: 20px;
            background: var(--bg-body);
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }

        .tuzuk-nav {
            position: sticky;
            top: 100px;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
            z-index: 10;
        }

        .tuzuk-nav-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
        }

        .tuzuk-nav-link {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            border-radius: var(--radius-md);
            margin-bottom: 0.5rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .tuzuk-nav-link:hover, .tuzuk-nav-link.active {
            background: rgba(var(--primary-rgb), 0.05);
            color: var(--primary);
            padding-left: 1.25rem;
        }

        .tuzuk-nav-link i {
            width: 20px;
            margin-right: 0.5rem;
            color: var(--primary);
            opacity: 0.7;
        }

        .tuzuk-card {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow);
            padding: 3rem;
            margin-bottom: 2rem;
        }

        .tuzuk-title {
            text-align: center;
            margin-bottom: 3rem;
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            position: relative;
            padding-bottom: 1.5rem;
        }

        .tuzuk-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--accent);
            border-radius: 50px;
        }

        .madde {
            margin-bottom: 3rem;
            padding-left: 1.5rem;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }

        .madde:hover {
            border-left-color: var(--primary);
        }

        .madde-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-main);
            display: flex;
            align-items: center;
        }

        .madde-title::before {
            content: '\f0da';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            color: var(--primary);
            margin-right: 1rem;
            font-size: 1.2rem;
        }

        .madde-content {
            color: var(--text-secondary);
            font-size: 1.05rem;
            line-height: 1.8;
        }

        .madde-content ol {
            padding-left: 1.5rem;
            margin-top: 1rem;
        }

        .madde-content li {
            margin-bottom: 0.75rem;
        }

        .alt-madde {
            background: rgba(var(--primary-rgb), 0.03);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        /* Back to top */
        .back-to-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.3s;
            z-index: 999;
            cursor: pointer;
            box-shadow: var(--shadow-lg);
        }

        .back-to-top.active {
            opacity: 1;
            bottom: 30px;
        }

        .back-to-top:hover {
            transform: translateY(-3px);
            background: var(--primary-dark);
            color: white;
        }
    </style>
</head>
<body>

    <!-- Top Bar -->
    <div class="py-2 bg-white border-bottom d-none d-lg-block text-sm text-muted">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex gap-3">
                <?php if (isset($contact['email'])): ?>
                    <span><i class="fas fa-envelope me-1 text-primary"></i> <?php echo htmlspecialchars($contact['email']); ?></span>
                <?php endif; ?>
                <?php if (isset($contact['phone'])): ?>
                    <span><i class="fas fa-phone me-1 text-primary"></i> <?php echo htmlspecialchars($contact['phone']); ?></span>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-3">
                <?php if (isset($social_media) && is_array($social_media)): ?>
                    <?php foreach ($social_media as $social): ?>
                        <a href="<?php echo htmlspecialchars($social['url']); ?>" class="text-muted hover:text-primary"><i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modern Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <img src="<?php echo $pageLogo; ?>" alt="Logo" height="40" class="d-inline-block align-text-top">
                <span><?php echo $pageTitle; ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="fa fa-bars fs-3"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-1">
                    <?php if (isset($navigation) && is_array($navigation)): ?>
                        <?php 
                        // Clean duplicate entries
                        $shown_navs = [];
                        foreach ($navigation as $nav_item): 
                            if (in_array($nav_item['title'], $shown_navs)) continue;
                            $shown_navs[] = $nav_item['title'];
                        ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == $nav_item['url']) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($nav_item['url']); ?>">
                                    <?php echo htmlspecialchars($nav_item['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3">
                        <a href="bagis.php" class="btn btn-modern btn-modern-primary px-4 py-2 text-sm"><i class="fas fa-heart me-2"></i>Bağış Yap</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1 class="display-4 fw-bold mb-3" data-aos="fade-right">Dernek Tüzüğü</h1>
            <nav aria-label="breadcrumb" data-aos="fade-right" data-aos-delay="100">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php" class="text-white-50 text-decoration-none">Ana Sayfa</a></li>
                    <li class="breadcrumb-item"><a href="hakkimizda.php" class="text-white-50 text-decoration-none">Hakkımızda</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">Tüzük</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container pb-5">
        <div class="row g-5">
            <!-- Sidebar -->
            <div class="col-lg-3 order-2 order-lg-1">
                <div class="tuzuk-nav sticky-lg-top" style="top: 120px;" data-aos="fade-up">
                    <h3 class="tuzuk-nav-title">İçindekiler</h3>
                    <nav class="nav flex-column">
                        <a class="tuzuk-nav-link active" href="#madde3"><i class="fas fa-chevron-right"></i> Faaliyet Alanı</a>
                        <a class="tuzuk-nav-link" href="#madde8"><i class="fas fa-chevron-right"></i> Üye Aidatları</a>
                        <a class="tuzuk-nav-link" href="#madde9"><i class="fas fa-chevron-right"></i> Dernek Organları</a>
                        <a class="tuzuk-nav-link" href="#madde10"><i class="fas fa-chevron-right"></i> Genel Kurul</a>
                        <a class="tuzuk-nav-link" href="#madde11"><i class="fas fa-chevron-right"></i> Yönetim Kurulu</a>
                    </nav>
                    
                </div>
            </div>

            <!-- Content -->
            <div class="col-lg-9 order-1 order-lg-2">
                <div class="tuzuk-card" data-aos="fade-up">
                    <h1 class="tuzuk-title">
                        <i class="fas fa-scroll text-primary opacity-25 me-3"></i>
                        Hacıkışla Köyü Derneği Tüzüğü
                    </h1>
                    
                    <div class="madde" id="madde3">
                        <h2 class="madde-title">Madde 3 - Derneğin Faaliyet Alanı</h2>
                        <div class="madde-content">
                            <p>Dernek, sosyal alanda ve iş dünyasında, yurt içinde ve yurt dışında faaliyet gösterir. Dernek, yukarıda belirtilen amacını gerçekleştirmek için, her biri tüm üyeleri üzerinde bağlayıcı olan tüm ilgili kanunlara uygun olarak aşağıdaki faaliyetlerde bulunabilir:</p>
                            <ol>
                                <li>Üyeleri arasında birlik, dayanışma ve ahengi sağlamak, Üyelerin, birbirlerini etkileyen ortak konularda açık iletişimi teşvik etmeye yönelik bir odak noktası olarak hareket etmek</li>
                                <li>Derneğin amacına, çalışma konusuna ve faaliyetlerine uygun olarak komite, alt grup ve çalışma grupları kurmak ve bunlar aracılığıyla araştırma ve çalışmalar yapmak, ilgili kişi, kuruluş, komite, kurum, vakıf ve derneklerle temas kurmak. Gerektiğinde kamuoyu oluşturmayı sağlamak da dâhil olmak üzere yasal ve bilimsel tüm faaliyet yöntem ve usullerini kullanarak teknik, sosyal ve kültürel etkinliklerde bulunmak</li>
                                <li>Derneğin faaliyetlerini sürdürebilmesi için ek gelir getirici faaliyetlerde bulunmak; Dernek, amaç ve hizmet konularını gerçekleştirmek için ihtiyaç duyduğu geliri temin etmek maksadı ile iktisadi, ticari ve sanayi işletmeleri kurup işletmeciye verebilir, bunları işletir veya yönetimlerinde yer alır. Vakıf veya Yardımlaşma Sandığı kurabilir</li>
                                <li>Çevresel ve teknik faaliyetler de dâhil olmak üzere emniyet ve işleyişe ilişkin uygulamalarda standartları yükseltmek amacıyla konferans, toplantı ve yayınlar aracılığıyla uzmanlığın paylaşılmasını ve en iyi uygulamalardan ders alınmasını sağlamak, hususi olmayan haber, bilgi ve teknolojinin ilgili kanunların izin verdiği ölçüde üyeler arasında aktarılmasını kolaylaştırmak. İlgili yayınları ilgili makamdan izin alarak izlemek, üyelerine ulaştırmak, mesleki broşür, bülten, gazete ve dergi çıkartmak</li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="madde" id="madde8">
                        <h2 class="madde-title">Madde 8 - Üye Aidatları</h2>
                        <div class="madde-content">
                            <p>Derneğe kayıtlı bulunan asil üyelerin her yıl ödemekle yükümlü oldukları aidatlardır. Yıllık aidat, her bir üye için on (10,00) TL. olarak ön görülmüştür.</p>
                            <p>Yıllık aidatların tespiti ve artırılması Yönetim Kurulunun yetkisindedir. Dernek üyeleri aidat borçlarını her takvim yılı içerisinde bir seferde ödemek zorundadır. Aidat borcunu ait olduğu yılın sonuna kadar ödemeyen üyeye, bir sonraki takvim yılı başında yönetim kurulunca yazılı olarak ödeme ihtarı gönderilir ve aidat borcunun 30 gün içerisinde ödenmesi istenir, bu süre içerisinde aidat borcunu ödemeyen üyeye başka bir ihtar gönderilmez ve Yönetim Kurulu kararı ile üyelikten çıkarılır.</p>
                        </div>
                    </div>
                    
                    <div class="madde" id="madde9">
                        <h2 class="madde-title">Madde 9 - Derneğin Organları</h2>
                        <div class="madde-content">
                            <p>Derneğin oluşturmak zorunda olduğu organları;</p>
                            <div class="alt-madde">
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check text-success me-2"></i><strong>A-</strong> Genel Kurul</li>
                                    <li><i class="fas fa-check text-success me-2"></i><strong>B-</strong> Yönetim Kurulu</li>
                                    <li><i class="fas fa-check text-success me-2"></i><strong>C-</strong> Denetleme Kurulu</li>
                                    <li><i class="fas fa-check text-success me-2"></i><strong>D-</strong> Disiplin Kurulu</li>
                                </ul>
                            </div>
                            <p class="mt-3">Derneğin zorunlu organları dışında, gerekli görülürse dernek üyeleri arasından, Yönetim Kurulunca görev ve yetkileri önceden belirtilmek kaydıyla, yardımcı organlar oluşturulur. Ancak bu organlara, zorunlu organların görev, yetki ve sorumlulukları devredilemez.</p>
                        </div>
                    </div>
                    
                    <div class="madde" id="madde10">
                        <h2 class="madde-title">Madde 10 - Genel Kurul</h2>
                        <div class="madde-content">
                            <p>Genel Kurul, derneğin en yetkili karar organıdır. Genel Kurul:</p>
                            <ol>
                                <li>Her yıl olağan olarak toplanır</li>
                                <li>Gerekli görüldüğünde Yönetim veya Denetleme Kurulunun çağrısı üzerine olağanüstü toplanabilir</li>
                                <li>Üyelerin beşte birinin yazılı isteği üzerine olağanüstü toplanması zorunludur</li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="madde" id="madde11">
                        <h2 class="madde-title">Madde 11 - Yönetim Kurulu</h2>
                        <div class="madde-content">
                            <p>Yönetim Kurulu, Genel Kurulca seçilen 5 asıl ve 5 yedek üyeden oluşur. Yönetim Kurulu:</p>
                            <ol>
                                <li>Derneği temsil eder ve dernek adına karar alır</li>
                                <li>Derneğin gelir ve gider hesaplarına ilişkin işlemleri yapar</li>
                                <li>Dernek tüzüğünün ve mevzuatın kendisine verdiği diğer işleri yapar ve yetkileri kullanır</li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="alert alert-info border-0 rounded-3 p-4 mt-5">
                        <div class="d-flex">
                            <div class="flex-shrink-0 me-3">
                                <i class="fas fa-info-circle fs-3 text-info"></i>
                            </div>
                            <div>
                                <h5 class="alert-heading fw-bold">Bilgilendirme</h5>
                                <p class="mb-0">Bu tüzük, Hacıkışla Köyü Derneği'nin temel işleyiş kurallarını içerir. Tüzüğün tam metnine ulaşmak veya detaylı bilgi almak için lütfen dernek yönetimi ile iletişime geçiniz.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <h4 class="mb-4">Hacıkışla Köyü Derneği</h4>
                    <p class="text-white-50"><?php echo htmlspecialchars($site['description_short'] ?? 'Hacıkışla Köyü Derneği, köyümüzün gelişimi ve dayanışması için çalışan bir sivil toplum kuruluşudur.'); ?></p>
                </div>
                <div class="col-lg-2 col-6">
                    <h5 class="mb-4">Kurumsal</h5>
                    <ul class="list-unstyled d-flex flex-column gap-2">
                        <li><a href="hakkimizda.php">Hakkımızda</a></li>
                        <li><a href="tuzuk.php">Tüzük</a></li>
                        <li><a href="tarihce.php">Tarihçemiz</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h5 class="mb-4">Hızlı Erişim</h5>
                    <ul class="list-unstyled d-flex flex-column gap-2">
                        <li><a href="haberler.php">Haberler</a></li>
                        <li><a href="projeler.php">Projeler</a></li>
                        <li><a href="galeri.php">Galeri</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5 class="mb-4">İletişim</h5>
                    <ul class="list-unstyled d-flex flex-column gap-3 text-white-50">
                        <li><i class="fas fa-map-marker-alt me-2 text-primary"></i> <?php echo htmlspecialchars($contact['address_short'] ?? ''); ?></li>
                        <li><i class="fas fa-phone me-2 text-primary"></i> <?php echo htmlspecialchars($contact['phone'] ?? ''); ?></li>
                        <li><i class="fas fa-envelope me-2 text-primary"></i> <?php echo htmlspecialchars($contact['email'] ?? ''); ?></li>
                    </ul>
                </div>
            </div>
            <div class="border-top border-secondary mt-5 pt-4 text-center text-white-50 text-sm">
                <p>&copy; <?php echo date('Y'); ?> Hacıkışla Köyü Derneği. Tüm hakları saklıdır.</p>
                <div class="mt-2">
                    <a href="privacy-policy.php" class="text-white-50 me-3 small text-decoration-none">Gizlilik Politikası</a>
                    <a href="cookie-policy.php" class="text-white-50 me-3 small text-decoration-none">Çerez Politikası</a>
                    <a href="terms-of-policy.php" class="text-white-50 small text-decoration-none">Kullanım Koşulları</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <div class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize AOS
            AOS.init({
                duration: 800,
                once: true,
                offset: 50
            });
            
            // Navbar Scroll
            const navbar = document.getElementById('main-navbar');
            window.addEventListener('scroll', function() {
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            });
            
            // Back to Top Button
            const backToTopButton = document.getElementById('backToTop');
            if (backToTopButton) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 300) {
                        backToTopButton.classList.add('active');
                    } else {
                        backToTopButton.classList.remove('active');
                    }
                });
                backToTopButton.addEventListener('click', function() {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                });
            }

            // Tüzük navigasyon active state
            const sections = document.querySelectorAll('.madde');
            const navLinks = document.querySelectorAll('.tuzuk-nav-link');

            window.addEventListener('scroll', () => {
                let current = '';
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    if (pageYOffset >= (sectionTop - 200)) {
                        current = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href').includes(current)) {
                        link.classList.add('active');
                    }
                });
            });
        });
    </script>
</body>
</html>