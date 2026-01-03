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

// Galeri kategorilerini çek
$categories = fetchData($conn, "SELECT * FROM gallery_categories ORDER BY display_order", true);

// Aktif kategori kontrolü
$active_category = isset($_GET['kategori']) ? $_GET['kategori'] : 'all';

// Galeri öğelerini çek
if ($active_category == 'all') {
    $gallery_items = fetchData($conn, "SELECT * FROM gallery ORDER BY date DESC", true);
} else {
    $active_category = $conn->real_escape_string($active_category);
    $gallery_items = fetchData($conn, "SELECT * FROM gallery WHERE category = '$active_category' ORDER BY date DESC", true);
}

// Sayfalama için değişkenler
$items_per_page = 12;
$total_items = count($gallery_items);
$total_pages = ceil($total_items / $items_per_page);
$current_page = isset($_GET['sayfa']) ? max(1, min($total_pages, intval($_GET['sayfa']))) : 1;
$offset = ($current_page - 1) * $items_per_page;
$gallery_items = array_slice($gallery_items, $offset, $items_per_page);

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
<html lang="<?php echo $pageLang; ?>">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <title><?php echo $pageTitle; ?> - Galeri</title>
    <meta name="description" content="<?php echo $pageDescription; ?> - Galeri">
    <meta name="keywords" content="<?php echo $pageKeywords; ?>, galeri, fotoğraflar, videolar">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <meta property="og:title" content="<?php echo $pageTitle; ?> - Galeri">
    <meta property="og:description" content="<?php echo $pageDescription; ?> - Galeri">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?> - Galeri">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?> - Galeri">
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
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lightgallery.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lg-zoom.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lg-thumbnail.css" rel="stylesheet">
    <link href="https://cdn.plyr.io/3.7.2/plyr.css" rel="stylesheet">
    
    <!-- Custom CSS -->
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
            --radius-full: 9999px;
            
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
            border-radius: var(--radius-full);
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

        /* Page Header */
        .page-header {
            background: var(--gradient-primary);
            color: var(--primary-text);
            padding: 6rem 0 4rem;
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

        /* Gallery Styles */
        .gallery-container {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 3rem;
        }
        
        .gallery-filters {
            margin-bottom: 2rem;
        }
        
        .filter-btn {
            padding: 0.5rem 1.25rem;
            border-radius: var(--radius-full);
            margin: 0.25rem;
            transition: all 0.3s ease;
            font-weight: 600;
            border: 2px solid transparent;
            background: var(--light);
            color: var(--text-main);
        }
        
        .filter-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: var(--shadow-primary);
        }
        
        .filter-btn:not(.active):hover {
            border-color: var(--primary-light);
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        .gallery-item {
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            height: 250px;
        }
        
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .gallery-item img, .gallery-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .gallery-item:hover img, .gallery-item:hover video {
            transform: scale(1.1);
        }
        
        .gallery-item-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            padding: 1.5rem;
            color: white;
            opacity: 0;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            height: 100%;
        }
        
        .gallery-item:hover .gallery-item-overlay {
            opacity: 1;
        }
        
        .gallery-item-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .gallery-item-date {
            font-size: 0.85rem;
            opacity: 0.9;
        }
        
        .gallery-item-type {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Pagination */
        .pagination {
            margin-top: 2rem;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .page-item .page-link {
            color: var(--text-main);
            border-radius: var(--radius-md);
            border: 1px solid var(--light);
            padding: 0.5rem 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
            box-shadow: var(--shadow-primary);
        }
        
        .page-item .page-link:hover {
            background-color: var(--light);
            color: var(--primary);
            transform: translateY(-2px);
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

        /* LightGallery Customization */
        .lg-backdrop {
            background-color: rgba(0, 0, 0, 0.95);
        }
        
        .lg-toolbar, .lg-prev, .lg-next, .lg-pager-outer {
            background-color: rgba(0, 0, 0, 0.4);
        }

        /* Preloader */
        #preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #fff;
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: opacity 0.5s ease;
        }
        
        #preloader.loaded {
            opacity: 0;
            pointer-events: none;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(var(--primary-rgb), 0.3);
            border-radius: 50%;
            border-top-color: var(--primary);
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
    <!-- Preloader -->
    <div id="preloader">
        <div class="spinner"></div>
    </div>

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
            <h1 class="display-4 fw-bold mb-3" data-aos="fade-right">Galeri</h1>
            <nav aria-label="breadcrumb" data-aos="fade-right" data-aos-delay="100">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php" class="text-white-50 text-decoration-none">Ana Sayfa</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">Galeri</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container pb-5">
        <div class="gallery-container">
            <!-- Gallery Filters -->
            <div class="gallery-filters text-center" data-aos="fade-up">
                <a href="galeri.php" class="btn filter-btn <?php echo $active_category == 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-images me-1"></i> Tümü
                </a>
                <?php foreach ($categories as $category): ?>
                    <a href="galeri.php?kategori=<?php echo $category['id']; ?>" class="btn filter-btn <?php echo $active_category == $category['id'] ? 'active' : ''; ?>">
                        <i class="fas fa-folder me-1"></i> <?php echo htmlspecialchars($category['category_name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Gallery Items -->
            <div class="row g-4" id="lightgallery">
                <?php if (empty($gallery_items)): ?>
                    <div class="col-12 text-center py-5">
                        <div class="alert alert-light border-0 shadow-sm">
                            <i class="fas fa-info-circle me-2 text-primary"></i> Bu kategoride henüz içerik bulunmamaktadır.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($gallery_items as $index => $item): ?>
                        <?php 
                        // Resim URL'lerini kontrol et
                        $thumbUrl = isset($item['thumb']) ? htmlspecialchars($item['thumb']) : '';
                        $fullUrl = isset($item['full']) ? htmlspecialchars($item['full']) : '';
                        $title = isset($item['title']) ? htmlspecialchars($item['title']) : 'Resim';
                        
                        // Geçersiz URL'leri atla
                        if (empty($thumbUrl) || empty($fullUrl)) {
                            continue;
                        }
                        ?>
                        <div class="col-lg-3 col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                            <div class="gallery-item" 
                                 data-src="<?php echo $fullUrl; ?>" 
                                 data-sub-html="<h4><?php echo $title; ?></h4>">
                                
                                <?php if (isset($item['type']) && $item['type'] == 'video'): ?>
                                    <video poster="<?php echo $thumbUrl; ?>" muted>
                                        <source src="<?php echo $thumbUrl; ?>" type="video/mp4">
                                    </video>
                                    <div class="gallery-item-type">
                                        <i class="fas fa-video"></i>
                                    </div>
                                <?php else: ?>
                                    <img src="<?php echo $thumbUrl; ?>" 
                                         alt="<?php echo $title; ?>" 
                                         loading="lazy"
                                         onerror="this.closest('.col-lg-3').style.display='none';">
                                    <div class="gallery-item-type">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="gallery-item-overlay">
                                    <div class="gallery-item-title"><?php echo $title; ?></div>
                                    <div class="gallery-item-date"><i class="far fa-calendar-alt me-1"></i> <?php echo date('d.m.Y', strtotime($item['date'])); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Galeri sayfaları" data-aos="fade-up">
                    <ul class="pagination">
                        <?php if ($current_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['sayfa' => $current_page - 1])); ?>" aria-label="Önceki">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['sayfa' => $i])); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($current_page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['sayfa' => $current_page + 1])); ?>" aria-label="Sonraki">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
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
    <script src="https://cdn.jsdelivr.net/npm/swiper@10.2.0/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/lightgallery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/plugins/zoom/lg-zoom.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/plugins/thumbnail/lg-thumbnail.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Preloader
            setTimeout(function() {
                const preloader = document.getElementById('preloader');
                if (preloader) {
                    preloader.classList.add('loaded');
                }
            }, 500);
            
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
            
            // LightGallery
            lightGallery(document.getElementById('lightgallery'), {
                plugins: [lgZoom, lgThumbnail],
                speed: 500,
                selector: '.gallery-item',
                mode: 'lg-fade',
                download: false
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
            
            // Mobile menu improvements
            const navbarToggler = document.querySelector('.navbar-toggler');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarToggler && navbarCollapse) {
                // Close menu when clicking outside
                document.addEventListener('click', function(event) {
                    const isClickInside = navbarToggler.contains(event.target) || navbarCollapse.contains(event.target);
                    if (!isClickInside && navbarCollapse.classList.contains('show')) {
                        navbarToggler.click();
                    }
                });
                
                // Close menu when clicking on a nav link (for mobile)
                const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>