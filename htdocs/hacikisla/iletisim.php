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

// Check if navigation table has active and priority columns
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

// Initialize theme with default values
$theme = $defaultTheme;

// Renk parlaklığını ayarlama fonksiyonu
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

// Renk kontrastını kontrol et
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

// Logo rengini analiz et ve tema renklerini belirle
// Not: Logo rengine göre tema rengi değişimi devre dışı bırakıldı.
/*
if (isset($site['logo']) && !empty($site['logo'])) {
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . htmlspecialchars($site['logo']);
    if (file_exists($logoPath)) {
        try {
            $imageContent = @file_get_contents($logoPath);
            if ($imageContent !== false) {
                $image = @imagecreatefromstring($imageContent);
                if ($image) {
                    $width = imagesx($image);
                    $height = imagesy($image);
                    $colors = [];
                    
                    for ($x = 0; $x < $width; $x += 5) {
                        for ($y = 0; $y < $height; $y += 5) {
                            $rgb = imagecolorat($image, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $g = ($rgb >> 8) & 0xFF;
                            $b = $rgb & 0xFF;
                            
                            if (($r > 240 && $g > 240 && $b > 240) || ($r < 15 && $g < 15 && $b < 15)) {
                                continue;
                            }
                            
                            $hex = sprintf("#%02x%02x%02x", $r, $g, $b);
                            
                            if (!isset($colors[$hex])) {
                                $colors[$hex] = 0;
                            }
                            $colors[$hex]++;
                        }
                    }
                    
                    arsort($colors);
                    $dominantColors = array_keys(array_slice($colors, 0, 3, true));
                    
                    if (count($dominantColors) >= 3) {
                        usort($dominantColors, function($a, $b) {
                            $aR = hexdec(substr($a, 1, 2));
                            $aG = hexdec(substr($a, 3, 2));
                            $aB = hexdec(substr($a, 5, 2));
                            
                            $bR = hexdec(substr($b, 1, 2));
                            $bG = hexdec(substr($b, 3, 2));
                            $bB = hexdec(substr($b, 5, 2));
                            
                            $aBrightness = 0.299 * $aR + 0.587 * $aG + 0.114 * $aB;
                            $bBrightness = 0.299 * $bR + 0.587 * $bG + 0.114 * $bB;
                            
                            return $bBrightness - $aBrightness;
                        });
                        
                        $theme['primary'] = $dominantColors[0];
                        $theme['secondary'] = $dominantColors[1];
                        $theme['accent'] = $dominantColors[2];
                        
                        $theme['primary_light'] = adjustBrightness($theme['primary'], 20);
                        $theme['primary_dark'] = adjustBrightness($theme['primary'], -20);
                        $theme['secondary_light'] = adjustBrightness($theme['secondary'], 20);
                        $theme['secondary_dark'] = adjustBrightness($theme['secondary'], -20);
                        $theme['accent_light'] = adjustBrightness($theme['accent'], 20);
                        $theme['accent_dark'] = adjustBrightness($theme['accent'], -20);
                        
                        $theme['primary_text'] = getContrastColor($theme['primary']);
                        $theme['secondary_text'] = getContrastColor($theme['secondary']);
                        $theme['accent_text'] = getContrastColor($theme['accent']);
                    }
                    
                    imagedestroy($image);
                }
            }
        } catch (Exception $e) {
            error_log("Error extracting colors from logo: " . $e->getMessage());
        }
    }
}
*/

// Sayfa başlığını belirle
$pageTitle = isset($site['title']) && !empty($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği';
$pageDescription = isset($site['description']) && !empty($site['description']) ? htmlspecialchars($site['description']) : 'Hacıkışla Köyü Derneği resmi web sitesi';
$pageKeywords = isset($site['keywords']) && !empty($site['keywords']) ? htmlspecialchars($site['keywords']) : 'dernek, köy, yardım, dayanışma, hacıkışla';
$pageAuthor = isset($site['author']) && !empty($site['author']) ? htmlspecialchars($site['author']) : 'Dernek Yönetimi';
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? htmlspecialchars($site['favicon']) : '/system/image/logo-png.png';
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? htmlspecialchars($site['logo']) : '/system/image/logo-png.png';
$pageCopyright = isset($site['copyright']) && !empty($site['copyright']) ? htmlspecialchars($site['copyright']) : '© ' . date('Y') . ' Hacıkışla Köyü Derneği. Tüm Hakları Saklıdır.';
$pageVersion = isset($site['version']) && !empty($site['version']) ? htmlspecialchars($site['version']) : '1.0.0';
$pageLang = isset($site['lang']) && !empty($site['lang']) ? htmlspecialchars($site['lang']) : 'tr';

// Base Path ayarı (Logo ve linkler için)
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

// Logo ve Favicon yolunu düzelt
if (strpos($pageLogo, '/') === 0) {
    $pageLogo = $basePath . $pageLogo;
}
if (strpos($pageFavicon, '/') === 0) {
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
    <meta name="google-adsense-account" content="ca-pub-8212832636647547">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <!-- SEO Meta Tags -->
    <title>İletişim - <?php echo $pageTitle; ?></title>
    <meta name="description" content="Hacıkışla Köyü Derneği ile iletişime geçin. Adres, telefon ve e-posta bilgilerimiz ile size nasıl ulaşabileceğinizi öğrenin.">
    <meta name="keywords" content="<?php echo $pageKeywords; ?>, iletişim, telefon, adres, e-posta">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="İletişim - <?php echo $pageTitle; ?>">
    <meta property="og:description" content="Hacıkışla Köyü Derneği ile iletişime geçin. Adres, telefon ve e-posta bilgilerimiz ile size nasıl ulaşabileceğinizi öğrenin.">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="İletişim - <?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="Hacıkışla Köyü Derneği ile iletişime geçin. Adres, telefon ve e-posta bilgilerimiz ile size nasıl ulaşabileceğinizi öğrenin.">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/twitter-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $basePath; ?>/assets/images/apple-touch-icon.png">
    
    <!-- JSON-LD Schema (Organization & ContactPoint) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "ContactPage",
      "name": "İletişim - <?php echo $pageTitle; ?>",
      "description": "Hacıkışla Köyü Derneği iletişim bilgileri",
      "url": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>",
      "mainEntity": {
        "@type": "Organization",
        "name": "Hacıkışla Köyü Derneği",
        "url": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>",
        "contactPoint": {
          "@type": "ContactPoint",
          "telephone": "+905557067681",
          "contactType": "customer service",
          "areaServed": "TR",
          "availableLanguage": "Turkish"
        }
      }
    }
    </script>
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
    <link href="https://cdn.jsdelivr.net/npm/swiper@10.2.0/swiper-bundle.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8212832636647547" crossorigin="anonymous"></script>
    
    <!-- Modern CSS -->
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

        .section-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            display: block;
            width: 100%;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
            margin: 0.5rem auto 0;
            opacity: 0.5;
        }

        /* Contact Section Styles */
        .contact-hero {
            background: var(--gradient-primary);
            color: white;
            padding: 5rem 0 3rem;
            position: relative;
            overflow: hidden;
        }

        .contact-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .contact-hero-content {
            position: relative;
            z-index: 1;
        }

        .contact-card {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            border: 1px solid rgba(0, 0, 0, 0.05);
            padding: 2.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            box-shadow: var(--shadow-md);
        }

        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(var(--primary-rgb), 0.1);
        }

        .contact-icon-wrapper {
            width: 70px;
            height: 70px;
            background: rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .contact-card:hover .contact-icon-wrapper {
            background: var(--primary);
            color: white;
            transform: scale(1.1) rotate(5deg);
        }

        .contact-info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1.25rem;
            background: rgba(var(--primary-rgb), 0.05);
            border-radius: var(--radius-lg);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .contact-info-item:hover {
            background: rgba(var(--primary-rgb), 0.1);
            transform: translateX(5px);
        }

        .contact-info-icon {
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .contact-form-modern {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            padding: 2.5rem;
            box-shadow: var(--shadow-lg);
        }

        .form-control-modern {
            border: 2px solid rgba(0, 0, 0, 0.08);
            border-radius: var(--radius-md);
            padding: 0.875rem 1.25rem;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .form-control-modern:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
            outline: none;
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

        .map-container {
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            height: 400px;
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
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo $basePath; ?>/index.php">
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
                        $shown_navs = [];
                        foreach ($navigation as $nav_item): 
                            if (in_array($nav_item['title'], $shown_navs)) continue;
                            $shown_navs[] = $nav_item['title'];
                        ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == $nav_item['url']) ? 'active' : ''; ?>" href="<?php echo $basePath . '/' . htmlspecialchars($nav_item['url']); ?>">
                                    <?php echo htmlspecialchars($nav_item['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3">
                        <a href="<?php echo $basePath; ?>/bagis.php" class="btn btn-modern btn-modern-primary px-4 py-2 text-sm"><i class="fas fa-heart me-2"></i>Bağış Yap</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contact Hero Section -->
    <section class="contact-hero">
        <div class="container contact-hero-content">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center" data-aos="fade-up">
                    <h1 class="display-4 fw-bold mb-3">İletişime Geçin</h1>
                    <p class="lead mb-0">Sorularınız, önerileriniz veya destek talepleriniz için bizimle iletişime geçebilirsiniz. Size en kısa sürede dönüş yapacağız.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4 mb-5">
                <!-- Contact Info Cards -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="contact-card text-center">
                        <div class="contact-icon-wrapper">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Adres</h4>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($contact['address'] ?? 'Adres bilgisi bulunmamaktadır.'); ?></p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="contact-card text-center">
                        <div class="contact-icon-wrapper">
                            <i class="fas fa-phone"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Telefon</h4>
                        <p class="text-muted mb-0">
                            <a href="tel:<?php echo htmlspecialchars(str_replace([' ', '(', ')', '-'], '', $contact['phone'] ?? '')); ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($contact['phone'] ?? 'Telefon bilgisi bulunmamaktadır.'); ?>
                            </a>
                        </p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="contact-card text-center">
                        <div class="contact-icon-wrapper">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h4 class="fw-bold mb-3">E-posta</h4>
                        <p class="text-muted mb-0">
                            <a href="mailto:<?php echo htmlspecialchars($contact['email'] ?? ''); ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($contact['email'] ?? 'E-posta bilgisi bulunmamaktadır.'); ?>
                            </a>
                        </p>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Contact Form -->
                <div class="col-lg-8" data-aos="fade-up">
                    <div class="contact-form-modern">
                        <h2 class="mb-4 fw-bold">Bize Mesaj Gönderin</h2>
                        <form id="contactForm" method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label fw-semibold">Ad Soyad <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-modern" id="name" name="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold">E-posta <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control form-control-modern" id="email" name="email" required>
                                </div>
                                <div class="col-12">
                                    <label for="subject" class="form-label fw-semibold">Konu <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-modern" id="subject" name="subject" required>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label fw-semibold">Mesajınız <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-modern" id="message" name="message" rows="6" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-modern btn-modern-primary">
                                        <i class="fas fa-paper-plane me-2"></i> Mesaj Gönder
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Contact Info Sidebar -->
                <div class="col-lg-4" data-aos="fade-left">
                    <div class="contact-card">
                        <h4 class="fw-bold mb-4">İletişim Bilgileri</h4>
                        
                        <?php if (isset($contact['address']) && !empty($contact['address'])): ?>
                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Adres</h6>
                                <p class="text-muted mb-0 small"><?php echo htmlspecialchars($contact['address']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (isset($contact['phone']) && !empty($contact['phone'])): ?>
                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Telefon</h6>
                                <p class="text-muted mb-0 small">
                                    <a href="tel:<?php echo htmlspecialchars(str_replace([' ', '(', ')', '-'], '', $contact['phone'])); ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($contact['phone']); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (isset($contact['email']) && !empty($contact['email'])): ?>
                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">E-posta</h6>
                                <p class="text-muted mb-0 small">
                                    <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($contact['email']); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (isset($social_media) && is_array($social_media) && !empty($social_media)): ?>
                        <div class="mt-4">
                            <h6 class="fw-bold mb-3">Sosyal Medya</h6>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php foreach ($social_media as $social): ?>
                                    <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-circle" style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center;" title="<?php echo htmlspecialchars($social['platform']); ?>">
                                        <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Map Section -->
            <?php if (isset($contact['map']) && !empty($contact['map'])): ?>
            <div class="row mt-5">
                <div class="col-12" data-aos="fade-up">
                    <h2 class="section-title">Konumumuz</h2>
                    <div class="map-container">
                        <?php echo $contact['map']; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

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
                        <li><a href="<?php echo $basePath; ?>/hakkimizda.php">Hakkımızda</a></li>
                        <li><a href="<?php echo $basePath; ?>/tuzuk.php">Tüzük</a></li>
                        <li><a href="<?php echo $basePath; ?>/tarihce.php">Tarihçemiz</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-6">
                    <h5 class="mb-4">Hızlı Erişim</h5>
                    <ul class="list-unstyled d-flex flex-column gap-2">
                        <li><a href="<?php echo $basePath; ?>/haberler.php">Haberler</a></li>
                        <li><a href="<?php echo $basePath; ?>/projeler.php">Projeler</a></li>
                        <li><a href="<?php echo $basePath; ?>/galeri.php">Galeri</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5 class="mb-4">İletişim</h5>
                    <ul class="list-unstyled d-flex flex-column gap-3 text-white-50">
                        <?php if (isset($contact['address_short'])): ?>
                        <li><i class="fas fa-map-marker-alt me-2 text-primary"></i> <?php echo htmlspecialchars($contact['address_short']); ?></li>
                        <?php endif; ?>
                        <?php if (isset($contact['phone'])): ?>
                        <li><i class="fas fa-phone me-2 text-primary"></i> <?php echo htmlspecialchars($contact['phone']); ?></li>
                        <?php endif; ?>
                        <?php if (isset($contact['email'])): ?>
                        <li><i class="fas fa-envelope me-2 text-primary"></i> <?php echo htmlspecialchars($contact['email']); ?></li>
                        <?php endif; ?>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({ duration: 800, once: true });
            
            // Navbar scroll effect
            const navbar = document.getElementById('main-navbar');
            window.addEventListener('scroll', function() {
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            });

            // Contact form submission
            const contactForm = document.getElementById('contactForm');
            if (contactForm) {
                contactForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Form validation
                    const name = document.getElementById('name').value.trim();
                    const email = document.getElementById('email').value.trim();
                    const subject = document.getElementById('subject').value.trim();
                    const message = document.getElementById('message').value.trim();
                    
                    if (!name || !email || !subject || !message) {
                        alert('Lütfen tüm alanları doldurun.');
                        return;
                    }
                    
                    // Email validation
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(email)) {
                        alert('Lütfen geçerli bir e-posta adresi girin.');
                        return;
                    }
                    
                    // Here you would normally send the form data to a server
                    alert('Mesajınız başarıyla gönderildi! En kısa sürede size dönüş yapacağız.');
                    contactForm.reset();
                });
            }
        });
    </script>
</body>
</html>
