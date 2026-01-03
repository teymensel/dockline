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

// Projects
$projectsQuery = "SELECT * FROM projects";
$projectsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM projects LIKE 'active'");
if ($projectsActiveCheck && $projectsActiveCheck->num_rows > 0) {
    $projectsQuery .= " WHERE active = 1";
}
$projectsPriorityCheck = safeQuery($conn, "SHOW COLUMNS FROM projects LIKE 'priority'");
if ($projectsPriorityCheck && $projectsPriorityCheck->num_rows > 0) {
    $projectsQuery .= " ORDER BY priority DESC, id DESC";
} else {
    $projectsQuery .= " ORDER BY id DESC";
}
$projects = fetchData($conn, $projectsQuery, true);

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
    <title>Projelerimiz - <?php echo $pageTitle; ?></title>
    <meta name="description" content="Hacıkışla Köyü Derneği'nin yürüttüğü projeler, etkinlikler ve toplumsal katkılar hakkında bilgi edinebilirsiniz.">
    <meta name="keywords" content="hacıkışla, dernek projeleri, toplumsal katkı, köy kalkınma projeleri, sosyal sorumluluk">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="Projelerimiz - <?php echo $pageTitle; ?>">
    <meta property="og:description" content="Hacıkışla Köyü Derneği'nin yürüttüğü projeler, etkinlikler ve toplumsal katkılar hakkında bilgi edinebilirsiniz.">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="Projelerimiz - <?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="Hacıkışla Köyü Derneği'nin yürüttüğü projeler, etkinlikler ve toplumsal katkılar hakkında bilgi edinebilirsiniz.">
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
            background: #0f172a; /* Fallback for --text-main */
            color: white;
            padding: 5rem 0 2rem;
            border-top-left-radius: 2rem;
            border-top-right-radius: 2rem;
            margin-top: 4rem;
        }

        .footer h4, .footer h5 {
            color: white !important;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .footer p {
            color: rgba(255, 255, 255, 0.5);
        }

        .footer ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer a:hover {
            color: white;
            padding-left: 5px;
        }

        .footer .border-top {
            border-color: rgba(255, 255, 255, 0.1) !important;
        }

        /* Page Specific Styles */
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

        /* Proje Kartları */
        .project-card {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 2rem;
            height: 100%;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .project-image {
            position: relative;
            overflow: hidden;
            height: 250px;
        }

        .project-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .project-card:hover .project-image img {
            transform: scale(1.1);
        }

        .project-status {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full, 50px);
            font-size: 0.875rem;
            font-weight: 600;
            z-index: 2;
            backdrop-filter: blur(5px);
        }

        .status-completed {
            background-color: rgba(40, 167, 69, 0.9);
            color: var(--white);
        }

        .status-ongoing {
            background-color: rgba(var(--primary-rgb), 0.9);
            color: var(--white);
        }

        .status-planned {
            background-color: rgba(255, 193, 7, 0.9);
            color: var(--text-main);
        }

        .project-content {
            padding: 1.5rem;
        }

        .project-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-main);
        }

        .project-description {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .project-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .project-meta-item {
            display: flex;
            align-items: center;
            font-size: 0.875rem;
            color: var(--text-secondary);
            background: var(--bg-body);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-sm);
        }

        .project-meta-item i {
            margin-right: 0.5rem;
            color: var(--primary);
        }

        .project-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(0,0,0,0.05);
            padding-top: 1rem;
            margin-top: auto;
        }

        /* Filtre Butonları */
        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 3rem;
            justify-content: center;
        }

        .filter-btn {
            padding: 0.75rem 2rem;
            border: 1px solid var(--primary);
            background: transparent;
            color: var(--primary);
            border-radius: var(--radius-full, 50px);
            transition: var(--transition-base, all 0.2s ease);
            cursor: pointer;
            font-weight: 600;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: var(--shadow-primary);
        }

        /* Proje Detay Modal */
        .project-modal .modal-content {
            border-radius: var(--radius-xl);
            overflow: hidden;
            border: none;
        }

        .project-modal .modal-header {
            background: var(--gradient-primary);
            color: white;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }
        
        .project-modal .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        .project-modal .modal-body {
            padding: 2rem;
        }

        .project-modal .modal-footer {
            border-top: 1px solid rgba(0,0,0,0.05);
            padding: 1rem 2rem;
        }

        .project-gallery {
            margin-top: 2rem;
        }
        
        .project-gallery h6 {
            margin-bottom: 1rem;
            font-weight: 700;
            color: var(--primary);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .gallery-item {
            border-radius: var(--radius-md);
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.3s ease;
            height: 120px;
        }

        .gallery-item:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-md);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Proje Yok Stili */
        .no-projects {
            text-align: center;
            padding: 4rem;
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-sm);
        }

        .no-projects i {
            font-size: 5rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }

        .no-projects h3 {
            color: var(--text-main);
            margin-bottom: 1rem;
            font-weight: 700;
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
            <h1 class="display-4 fw-bold mb-3" data-aos="fade-right">Projelerimiz</h1>
            <nav aria-label="breadcrumb" data-aos="fade-right" data-aos-delay="100">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php" class="text-white-50 text-decoration-none">Ana Sayfa</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">Projeler</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container pb-5">
        <!-- Proje Filtreleri -->
        <div class="row mb-4" data-aos="fade-up">
            <div class="col-12">
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all">Tüm Projeler</button>
                    <button class="filter-btn" data-filter="completed">Tamamlananlar</button>
                    <button class="filter-btn" data-filter="ongoing">Devam Edenler</button>
                    <button class="filter-btn" data-filter="planned">Planlananlar</button>
                </div>
            </div>
        </div>

        <!-- Projeler Grid -->
        <div class="row g-4" id="projects-grid">
            <?php if ($projects && count($projects) > 0): ?>
                <?php foreach ($projects as $project): 
                    // Proje durumunu belirle
                    $status_class = '';
                    $status_filter = 'planned';
                    if (isset($project['status'])) {
                        $status_filter = $project['status'];
                        if ($project['status'] == 'completed') {
                            $status_class = 'status-completed';
                            $status_text = 'Tamamlandı';
                        } elseif ($project['status'] == 'ongoing') {
                            $status_class = 'status-ongoing';
                            $status_text = 'Devam Ediyor';
                        } else {
                            $status_class = 'status-planned';
                            $status_text = 'Planlanan';
                        }
                    } else {
                        $status_class = 'status-planned';
                        $status_text = 'Planlanan';
                    }
                ?>
                <div class="col-lg-4 col-md-6 project-item" data-status="<?php echo $status_filter; ?>" data-aos="fade-up">
                    <div class="project-card h-100 d-flex flex-column">
                        <div class="project-image">
                            <?php if (!empty($project['image'])): ?>
                                <img src="<?php echo htmlspecialchars($project['image']); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>">
                            <?php else: ?>
                                <img src="/assets/images/project-placeholder.jpg" alt="Proje Görseli">
                            <?php endif; ?>
                            <span class="project-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                        </div>
                        <div class="project-content d-flex flex-column flex-grow-1">
                            <h3 class="project-title"><?php echo htmlspecialchars($project['title']); ?></h3>
                            <p class="project-description flex-grow-1"><?php echo htmlspecialchars(substr($project['description'], 0, 120)); ?>...</p>
                            
                            <div class="project-meta">
                                <?php if (!empty($project['start_date'])): ?>
                                <div class="project-meta-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('d.m.Y', strtotime($project['start_date'])); ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($project['location'])): ?>
                                <div class="project-meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($project['location']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="project-footer mt-auto">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#projectModal<?php echo $project['id']; ?>">
                                    Detayları Gör
                                </button>
                                <?php if (!empty($project['external_link'])): ?>
                                <a href="<?php echo htmlspecialchars($project['external_link']); ?>" target="_blank" class="btn btn-primary btn-sm rounded-pill">
                                    Katıl <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Proje Detay Modal -->
                <div class="modal fade project-modal" id="projectModal<?php echo $project['id']; ?>" tabindex="-1" aria-labelledby="projectModalLabel<?php echo $project['id']; ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold" id="projectModalLabel<?php echo $project['id']; ?>"><?php echo htmlspecialchars($project['title']); ?></h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php if (!empty($project['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($project['image']); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>" class="img-fluid rounded mb-4 w-100 shadow-sm" style="max-height: 400px; object-fit: cover;">
                                <?php endif; ?>
                                
                                <div class="project-meta mb-4 p-3 bg-light rounded-3">
                                    <div class="row g-3">
                                        <?php if (!empty($project['start_date'])): ?>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center text-secondary">
                                                <i class="fas fa-calendar-alt me-2 text-primary"></i>
                                                <strong>Başlangıç:</strong>&nbsp;<?php echo date('d.m.Y', strtotime($project['start_date'])); ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($project['end_date']) && $project['status'] == 'completed'): ?>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center text-secondary">
                                                <i class="fas fa-calendar-check me-2 text-success"></i>
                                                <strong>Bitiş:</strong>&nbsp;<?php echo date('d.m.Y', strtotime($project['end_date'])); ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($project['location'])): ?>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center text-secondary">
                                                <i class="fas fa-map-marker-alt me-2 text-danger"></i>
                                                <strong>Konum:</strong>&nbsp;<?php echo htmlspecialchars($project['location']); ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center text-secondary">
                                                <i class="fas fa-tasks me-2 text-warning"></i>
                                                <strong>Durum:</strong>&nbsp;<span class="<?php echo $status_class; ?> px-2 py-0 rounded-pill text-xs"><?php echo $status_text; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="project-description-full mb-4">
                                    <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">Proje Hakkında</h6>
                                    <div class="text-secondary" style="line-height: 1.8;">
                                        <?php echo nl2br(htmlspecialchars($project['description'])); ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($project['gallery_images'])): 
                                    $gallery_images = json_decode($project['gallery_images'], true);
                                    if (is_array($gallery_images) && count($gallery_images) > 0):
                                ?>
                                <div class="project-gallery">
                                    <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">Proje Galerisi</h6>
                                    <div class="gallery-grid">
                                        <?php foreach ($gallery_images as $image): ?>
                                        <div class="gallery-item">
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Proje Görseli" class="img-fluid">
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; endif; ?>
                            </div>
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Kapat</button>
                                <?php if (!empty($project['external_link'])): ?>
                                <a href="<?php echo htmlspecialchars($project['external_link']); ?>" target="_blank" class="btn btn-primary rounded-pill px-4">
                                    Projeye Katıl <i class="fas fa-external-link-alt ms-1"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="no-projects" data-aos="fade-up">
                        <i class="fas fa-folder-open mb-3 text-muted" style="font-size: 4rem; opacity: 0.5;"></i>
                        <h3 class="fw-bold text-dark">Henüz bir proje bulunmamaktadır</h3>
                        <p class="text-muted">Yakın zamanda yeni projelerimizle ilgili bilgiler paylaşılacaktır.</p>
                        <a href="index.php" class="btn btn-primary mt-3 rounded-pill px-4">Ana Sayfaya Dön</a>
                    </div>
                </div>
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

            // Proje Filtreleme
            const filterButtons = document.querySelectorAll('.filter-btn');
            const projectItems = document.querySelectorAll('.project-item');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Aktif buton sınıfını güncelle
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    const filterValue = this.getAttribute('data-filter');
                    
                    // Projeleri filtrele
                    projectItems.forEach(item => {
                        if (filterValue === 'all' || item.getAttribute('data-status') === filterValue) {
                            item.style.display = 'block';
                            // Animasyonu yeniden tetikle
                            item.classList.remove('aos-animate');
                            setTimeout(() => {
                                item.classList.add('aos-animate');
                            }, 50);
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
            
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