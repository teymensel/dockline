<?php
// Veritabanı bağlantısını dahil et
require 'database.php';
date_default_timezone_set('Europe/Istanbul');

// Hata raporlama ayarları
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Veritabanı sorgularında hata kontrolü
function safeQuery($conn, $query, $params = []) {
    try {
        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $types = '';
            $values = [];
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } elseif (is_string($param)) {
                    $types .= 's';
                } else {
                    $types .= 'b';
                }
                $values[] = $param;
            }
            
            $stmt->bind_param($types, ...$values);
            $result = $stmt->execute();
            
            if (strtoupper(substr($query, 0, 6)) === 'SELECT') {
                $result = $stmt->get_result();
            }
            
            return $result;
        } else {
            $result = $conn->query($query);
            if (!$result) {
                throw new Exception("Query error: " . $conn->error);
            }
            return $result;
        }
    } catch (Exception $e) {
        error_log("Database error: " . $e->getMessage());
        return false;
    }
}

// Güvenli veri çekme fonksiyonu
function fetchData($conn, $query, $params = [], $fetchAll = false) {
    $result = safeQuery($conn, $query, $params);
    if (!$result) {
        return $fetchAll ? [] : null;
    }
    
    if (is_object($result)) {
        return $fetchAll ? $result->fetch_all(MYSQLI_ASSOC) : $result->fetch_assoc();
    }
    
    return $fetchAll ? [] : null;
}

// Veritabanından verileri çek
$site = fetchData($conn, "SELECT * FROM site LIMIT 1");
$contact = fetchData($conn, "SELECT * FROM contact LIMIT 1");
$social_media = fetchData($conn, "SELECT * FROM social_media", [], true);
$team = fetchData($conn, "SELECT * FROM team ORDER BY priority DESC LIMIT 4", [], true);
$whatsapp = fetchData($conn, "SELECT * FROM whatsapp LIMIT 1");

// Duyurular
$announcement = fetchData($conn, 
    "SELECT * FROM announcement WHERE status = 1 ORDER BY priority DESC, id DESC LIMIT 1"
);

// Hizmetler
$servicesQuery = "SELECT * FROM services";
$servicesActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM services LIKE 'active'");
if ($servicesActiveCheck && $servicesActiveCheck->num_rows > 0) {
    $servicesQuery .= " WHERE active = 1";
}
$servicesQuery .= " ORDER BY priority DESC, id ASC LIMIT 6";
$services = fetchData($conn, $servicesQuery, [], true);

// Navigasyon
$navigationQuery = "SELECT * FROM navigation";
$navActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM navigation LIKE 'active'");
if ($navActiveCheck && $navActiveCheck->num_rows > 0) {
    $navigationQuery .= " WHERE active = 1";
}
$navigationQuery .= " ORDER BY priority ASC";
$navigation = fetchData($conn, $navigationQuery, [], true);

// Haberler/Blog
$newsQuery = "SELECT * FROM news WHERE status = 2";
$featuredCheck = safeQuery($conn, "SHOW COLUMNS FROM news LIKE 'featured'");
if ($featuredCheck && $featuredCheck->num_rows > 0) {
    $newsQuery .= " ORDER BY featured DESC, date DESC";
} else {
    $newsQuery .= " ORDER BY date DESC";
}
$newsQuery .= " LIMIT 3";
$news = fetchData($conn, $newsQuery, [], true);

// Projeler/Çalışmalar
$projectsQuery = "SELECT * FROM projects";
$projectsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM projects LIKE 'active'");
if ($projectsActiveCheck && $projectsActiveCheck->num_rows > 0) {
    $projectsQuery .= " WHERE active = 1";
}
$projectsQuery .= " ORDER BY priority DESC, id DESC LIMIT 6";
$projects = fetchData($conn, $projectsQuery, [], true);

// Müşteri Yorumları
$testimonialsQuery = "SELECT * FROM testimonials";
$testimonialsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM testimonials LIKE 'active'");
if ($testimonialsActiveCheck && $testimonialsActiveCheck->num_rows > 0) {
    $testimonialsQuery .= " WHERE active = 1";
}
$testimonialsQuery .= " ORDER BY priority DESC, id DESC LIMIT 4";
$testimonials = fetchData($conn, $testimonialsQuery, [], true);

// İstatistikler
$stats = fetchData($conn, "SELECT * FROM stats ORDER BY id ASC", [], true);

// Müşteriler/Partnerler
$clientsQuery = "SELECT * FROM clients";
$clientsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM clients LIKE 'active'");
if ($clientsActiveCheck && $clientsActiveCheck->num_rows > 0) {
    $clientsQuery .= " WHERE active = 1";
}
$clientsQuery .= " ORDER BY priority DESC, id ASC LIMIT 8";
$clients = fetchData($conn, $clientsQuery, [], true);

// Default theme colors - Kurumsal tema için daha profesyonel renkler
$defaultTheme = [
    'primary' => '#2563eb', // Mavi
    'primary_light' => '#3b82f6',
    'primary_dark' => '#1d4ed8',
    'secondary' => '#64748b', // Gri-mavi
    'secondary_light' => '#94a3b8',
    'secondary_dark' => '#475569',
    'accent' => '#f59e0b', // Turuncu
    'accent_light' => '#fbbf24',
    'accent_dark' => '#d97706',
    'dark' => '#1e293b',
    'light' => '#f8fafc',
    'primary_text' => '#ffffff',
    'secondary_text' => '#ffffff',
    'accent_text' => '#ffffff'
];

// Initialize theme with default values
$theme = $defaultTheme;

// Renk parlaklığını ayarlama fonksiyonu
function adjustBrightness($hex, $steps) {
    // Hex rengi RGB'ye dönüştür
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $r = hexdec(substr($hex, 0, 1).substr($hex, 0, 1));
        $g = hexdec(substr($hex, 1, 1).substr($hex, 1, 1));
        $b = hexdec(substr($hex, 2, 1).substr($hex, 2, 1));
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    
    // RGB değerlerini ayarla
    $r = max(0, min(255, $r + $steps * 2.55));
    $g = max(0, min(255, $g + $steps * 2.55));
    $b = max(0, min(255, $b + $steps * 2.55));
    
    // RGB'yi hex'e dönüştür
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Renk kontrastını kontrol et
function getContrastColor($hexColor) {
    // Hex rengi RGB'ye dönüştür
    $hexColor = ltrim($hexColor, '#');
    if (strlen($hexColor) == 3) {
        $r = hexdec(substr($hexColor, 0, 1).substr($hexColor, 0, 1));
        $g = hexdec(substr($hexColor, 1, 1).substr($hexColor, 1, 1));
        $b = hexdec(substr($hexColor, 2, 1).substr($hexColor, 2, 1));
    } else {
        $r = hexdec(substr($hexColor, 0, 2));
        $g = hexdec(substr($hexColor, 2, 2));
        $b = hexdec(substr($hexColor, 4, 2));
    }
    
    // Parlaklık hesapla (0.299*R + 0.587*G + 0.114*B)
    $brightness = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    
    // Parlaklık 0.5'ten büyükse siyah, değilse beyaz döndür
    return ($brightness > 0.5) ? '#000000' : '#ffffff';
}

// Logo rengini analiz et ve tema renklerini belirle - only if logo exists
if (isset($site['logo']) && !empty($site['logo'])) {
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . parse_url($site['logo'], PHP_URL_PATH);
    if (file_exists($logoPath)) {
        try {
            // Logo dosyasını yükle
            $imageContent = @file_get_contents($logoPath);
            if ($imageContent === false) {
                throw new Exception("Could not read logo file");
            }
            
            $image = @imagecreatefromstring($imageContent);
            if (!$image) {
                throw new Exception("Could not create image from string");
            }
            
            // Resmin boyutlarını al
            $width = imagesx($image);
            $height = imagesy($image);
            
            // Renk sayaçları
            $colors = [];
            
            // Resmi örnekle (her 5 pikselde bir)
            for ($x = 0; $x < $width; $x += 5) {
                for ($y = 0; $y < $height; $y += 5) {
                    $rgb = imagecolorat($image, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    
                    // Beyaz ve siyaha yakın renkleri atla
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
            
            // Renkleri kullanım sıklığına göre sırala
            arsort($colors);
            
            // En çok kullanılan renkleri al
            $dominantColors = array_keys(array_slice($colors, 0, 3, true));
            if (count($dominantColors) >= 3) {
                // Renkleri parlaklığa göre sırala
                usort($dominantColors, function($a, $b) {
                    $aR = hexdec(substr($a, 1, 2));
                    $aG = hexdec(substr($a, 3, 2));
                    $aB = hexdec(substr($a, 5, 2));
                    $bR = hexdec(substr($b, 1, 2));
                    $bG = hexdec(substr($b, 3, 2));
                    $bB = hexdec(substr($b, 5, 2));
                    
                    $aBrightness = 0.299 * $aR + 0.587 * $aG + 0.114 * $aB;
                    $bBrightness = 0.299 * $bR + 0.587 * $bG + 0.114 * $bB;
                    
                    return $bBrightness - $aBrightness; // Koyu renkten açık renge sırala
                });
                
                // Renkleri ata
                $theme['primary'] = $dominantColors[0];
                $theme['secondary'] = $dominantColors[1];
                $theme['accent'] = $dominantColors[2];
                
                // Türetilmiş renkler
                $theme['primary_light'] = adjustBrightness($theme['primary'], 20);
                $theme['primary_dark'] = adjustBrightness($theme['primary'], -20);
                $theme['secondary_light'] = adjustBrightness($theme['secondary'], 20);
                $theme['secondary_dark'] = adjustBrightness($theme['secondary'], -20);
                $theme['accent_light'] = adjustBrightness($theme['accent'], 20);
                $theme['accent_dark'] = adjustBrightness($theme['accent'], -20);
                
                // Metin renkleri
                $theme['primary_text'] = getContrastColor($theme['primary']);
                $theme['secondary_text'] = getContrastColor($theme['secondary']);
                $theme['accent_text'] = getContrastColor($theme['accent']);
            }
            
            // Temizlik
            imagedestroy($image);
        } catch (Exception $e) {
            // Hata durumunda varsayılan renkleri kullan
            error_log("Error extracting colors from logo: " . $e->getMessage());
        }
    }
}

// Sayfa başlığını belirle
$pageTitle = isset($site['title']) && !empty($site['title']) ? htmlspecialchars($site['title'], ENT_QUOTES, 'UTF-8') : 'TechVision Yazılım';

// Sayfa açıklamasını belirle
$pageDescription = isset($site['description']) && !empty($site['description']) ? 
    htmlspecialchars($site['description'], ENT_QUOTES, 'UTF-8') : 
    'Yenilikçi yazılım çözümleri ile işinizi geleceğe taşıyoruz.';

// Sayfa anahtar kelimelerini belirle
$pageKeywords = isset($site['keywords']) && !empty($site['keywords']) ? 
    htmlspecialchars($site['keywords'], ENT_QUOTES, 'UTF-8') : 
    'yazılım, web geliştirme, mobil uygulama, kurumsal çözümler, dijital dönüşüm';

// Sayfa yazarını belirle
$pageAuthor = isset($site['author']) && !empty($site['author']) ? 
    htmlspecialchars($site['author'], ENT_QUOTES, 'UTF-8') : 
    'TechVision Yazılım';

// Sayfa favicon'unu belirle
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? 
    htmlspecialchars($site['favicon'], ENT_QUOTES, 'UTF-8') : 
    '/assets/images/favicon.png';

// Sayfa logosunu belirle
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? 
    htmlspecialchars($site['logo'], ENT_QUOTES, 'UTF-8') : 
    '/assets/images/logo.png';

// Sayfa telif hakkı metnini belirle
$pageCopyright = isset($site['copyright']) && !empty($site['copyright']) ? 
    htmlspecialchars($site['copyright'], ENT_QUOTES, 'UTF-8') : 
    '© ' . date('Y') . ' TechVision Yazılım. Tüm Hakları Saklıdır.';

// Sayfa versiyonunu belirle (önbellek kontrolü için)
$pageVersion = isset($site['version']) && !empty($site['version']) ? 
    htmlspecialchars($site['version'], ENT_QUOTES, 'UTF-8') : 
    '1.0.0';

// Sayfa dilini belirle
$pageLang = isset($site['lang']) && !empty($site['lang']) ? 
    htmlspecialchars($site['lang'], ENT_QUOTES, 'UTF-8') : 
    'tr';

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

// RGB değerlerini hesapla
$primaryRgb = hexToRgb($theme['primary']);
$secondaryRgb = hexToRgb($theme['secondary']);
$accentRgb = hexToRgb($theme['accent']);
$darkRgb = hexToRgb($theme['dark']);
$lightRgb = hexToRgb($theme['light']);
?>
<!DOCTYPE html>
<html lang="<?php echo $pageLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- SEO Meta Tags -->
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="<?php echo $pageKeywords; ?>">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo $pageDescription; ?>">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]"; ?>/assets/images/og-image.jpg">
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?>">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]"; ?>/assets/images/twitter-image.jpg">
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $pageFavicon; ?>" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <!-- Preload Critical Resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" as="style">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/swiper@10.2.0/swiper-bundle.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <!-- Custom CSS with Dynamic Theme Colors -->
    <style>
        :root {
           /* Primary Colors */
            --primary: <?php echo $theme['primary']; ?>;
            --primary-light: <?php echo $theme['primary_light']; ?>;
            --primary-dark: <?php echo $theme['primary_dark']; ?>;
            --primary-text: <?php echo $theme['primary_text']; ?>;
            /* Secondary Colors */
            --secondary: <?php echo $theme['secondary']; ?>;
            --secondary-light: <?php echo $theme['secondary_light']; ?>;
            --secondary-dark: <?php echo $theme['secondary_dark']; ?>;
            --secondary-text: <?php echo $theme['secondary_text']; ?>;
            /* Accent Colors */
            --accent: <?php echo $theme['accent']; ?>;
            --accent-light: <?php echo $theme['accent_light']; ?>;
            --accent-dark: <?php echo $theme['accent_dark']; ?>;
            --accent-text: <?php echo $theme['accent_text']; ?>;
            /* Neutral Colors */
            --dark: <?php echo $theme['dark']; ?>;
            --light: <?php echo $theme['light']; ?>;
            --white: #ffffff;
            --black: #000000;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
            /* Semantic Colors */
            --success: #10b981;
            --info: #0ea5e9;
            --warning: #f59e0b;
            --danger: #ef4444;
            /* Text Colors */
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --text-light: #f8fafc;
            /* Background Colors */
            --bg-light: #f8fafc;
            --bg-dark: #0f172a;
            --bg-white: #ffffff;
            --bg-primary: var(--primary);
            --bg-secondary: var(--secondary);
            --bg-accent: var(--accent);
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--primary), var(--primary-dark));
            --gradient-secondary: linear-gradient(135deg, var(--secondary), var(--secondary-dark));
            --gradient-accent: linear-gradient(135deg, var(--accent), var(--accent-dark));
            --gradient-primary-light: linear-gradient(135deg, var(--primary-light), var(--primary));
            --gradient-dark: linear-gradient(135deg, var(--gray-800), var(--gray-900));
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-primary: 0 4px 14px 0 rgba(<?php echo $primaryRgb; ?>, 0.39);
            --shadow-accent: 0 4px 14px 0 rgba(<?php echo $accentRgb; ?>, 0.39);
            /* Border Radius */
            --border-radius-sm: 0.25rem;
            --border-radius: 0.375rem;
            --border-radius-lg: 0.5rem;
            --border-radius-xl: 0.75rem;
            --border-radius-2xl: 1rem;
            --border-radius-pill: 50rem;
            --border-radius-circle: 50%;
            /* Spacing */
            --spacing-1: 0.25rem;
            --spacing-2: 0.5rem;
            --spacing-3: 1rem;
            --spacing-4: 1.5rem;
            --spacing-5: 3rem;
            /* Transitions */
            --transition-base: all 0.2s ease-in-out;
            --transition-slow: all 0.3s ease-in-out;
            --transition-slower: all 0.5s ease-in-out;
            /* Z-index */
            --z-dropdown: 1000;
            --z-sticky: 1020;
            --z-fixed: 1030;
            --z-modal-backdrop: 1040;
            --z-modal: 1050;
            --z-popover: 1060;
            --z-tooltip: 1070;
            /* Computed RGB values for opacity support */
            --primary-rgb: <?php echo $primaryRgb; ?>;
            --secondary-rgb: <?php echo $secondaryRgb; ?>;
            --accent-rgb: <?php echo $accentRgb; ?>;
            --dark-rgb: <?php echo $darkRgb; ?>;
            --light-rgb: <?php echo $lightRgb; ?>;
            /* Font Families */
            --font-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            --font-secondary: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            --font-monospace: SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace;
            /* Container Max Widths */
            --container-max-width-xl: 1320px;
            --container-max-width-lg: 1140px;
            --container-max-width-md: 960px;
            --container-max-width-sm: 720px;
            --container-max-width-xs: 540px;
        }
        
        /* Base Styles */
        html {
            scroll-behavior: smooth;
            scroll-padding-top: 80px;
            font-size: 16px;
        }
        
        body {
            font-family: var(--font-primary);
            color: var(--text-dark);
            background-color: var(--bg-light);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-secondary);
            font-weight: 700;
            line-height: 1.2;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }
        
        h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            letter-spacing: -0.02em;
        }
        
        h2 {
            font-size: clamp(2rem, 4vw, 3rem);
            letter-spacing: -0.01em;
        }
        
        h3 {
            font-size: clamp(1.5rem, 3vw, 2.25rem);
        }
        
        h4 {
            font-size: clamp(1.25rem, 2vw, 1.75rem);
        }
        
        h5 {
            font-size: clamp(1.1rem, 1.5vw, 1.5rem);
        }
        
        h6 {
            font-size: clamp(1rem, 1.2vw, 1.25rem);
        }
        
        p {
            margin-bottom: 1rem;
        }
        
        a {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition-base);
        }
        
        a:hover {
            color: var(--primary-dark);
            text-decoration: none;
        }
        
        img {
            max-width: 100%;
            height: auto;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--gray-200);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: var(--border-radius-pill);
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
        
        /* Selection */
        ::selection {
            background-color: var(--primary);
            color: var(--primary-text);
        }
        
        /* Buttons */
        .btn {
            font-weight: 500;
            padding: 0.625rem 1.5rem;
            border-radius: var(--border-radius);
            transition: var(--transition-base);
            text-transform: none;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.01em;
        }
        
        .btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }
        
        .btn:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }
        
        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }
            20% {
                transform: scale(25, 25);
                opacity: 0.3;
            }
            100% {
                opacity: 0;
                transform: scale(40, 40);
            }
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            color: var(--primary-text);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            color: var(--primary-text);
            box-shadow: var(--shadow-primary);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            border-color: var(--secondary);
            color: var(--secondary-text);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-secondary:hover, .btn-secondary:focus {
            background-color: var(--secondary-dark);
            border-color: var(--secondary-dark);
            color: var(--secondary-text);
            box-shadow: var(--shadow);
            transform: translateY(-2px);
        }
        
        .btn-accent {
            background-color: var(--accent);
            border-color: var(--accent);
            color: var(--accent-text);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-accent:hover, .btn-accent:focus {
            background-color: var(--accent-dark);
            border-color: var(--accent-dark);
            color: var(--accent-text);
            box-shadow: var(--shadow-accent);
            transform: translateY(-2px);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
            background-color: transparent;
        }
        
        .btn-outline-primary:hover, .btn-outline-primary:focus {
            background-color: var(--primary);
            border-color: var(--primary);
            color: var(--primary-text);
            box-shadow: var(--shadow-primary);
            transform: translateY(-2px);
        }
        
        .btn-link {
            color: var(--primary);
            text-decoration: none;
            padding: 0;
            font-weight: 500;
            background: transparent;
            border: none;
        }
        
        .btn-link:hover, .btn-link:focus {
            color: var(--primary-dark);
            text-decoration: none;
            background: transparent;
            border: none;
            box-shadow: none;
        }
        
        .btn-lg {
            padding: 0.75rem 2rem;
            font-size: 1.1rem;
        }
        
        .btn-sm {
            padding: 0.375rem 1rem;
            font-size: 0.875rem;
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            transition: var(--transition-base);
            box-shadow: var(--shadow);
            height: 100%;
            background-color: var(--white);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        
        .card-body {
            padding: 1.75rem;
        }
        
        .card-title {
            margin-bottom: 0.75rem;
            font-weight: 600;
        }
        
        .card-text {
            color: var(--text-muted);
        }
        
        .card-footer {
            background-color: transparent;
            border-top: 1px solid var(--gray-200);
            padding: 1.25rem 1.75rem;
        }
        
        /* Top Bar */
        .top-bar {
            background: var(--dark);
            color: var(--white);
            padding: 0.5rem 0;
            font-size: 0.875rem;
            position: relative;
            z-index: var(--z-fixed);
        }
        
        .top-bar a {
            color: var(--white);
            text-decoration: none;
            transition: var(--transition-base);
        }
        
        .top-bar a:hover {
            color: var(--primary-light);
        }
        
        .top-bar .social-links a {
            margin-left: 0.75rem;
            font-size: 1rem;
        }
        
        /* Navbar */
        .navbar {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 1rem 0;
            transition: var(--transition-base);
        }
        
        .navbar.scrolled {
            padding: 0.75rem 0;
            box-shadow: var(--shadow-lg);
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            font-weight: 700;
            color: var(--primary);
            font-size: 1.5rem;
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 0.75rem;
            transition: var(--transition-base);
        }
        
        .navbar.scrolled .navbar-brand img {
            height: 35px;
        }
        
        .navbar-nav .nav-link {
            color: var(--text-dark);
            font-weight: 500;
            padding: 0.5rem 1rem;
            position: relative;
            transition: var(--transition-base);
        }
        
        .navbar-nav .nav-link:hover, .navbar-nav .nav-link.active {
            color: var(--primary);
        }
        
        .navbar-nav .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background-color: var(--primary);
            transition: var(--transition-base);
            transform: translateX(-50%);
        }
        
        .navbar-nav .nav-link:hover::after, .navbar-nav .nav-link.active::after {
            width: 30px;
        }
        
        .navbar-toggler {
            border: none;
            padding: 0;
            width: 30px;
            height: 20px;
            position: relative;
            transition: var(--transition-base);
            background-color: transparent;
        }
        
        .navbar-toggler:focus {
            box-shadow: none;
        }
        
        .navbar-toggler-icon {
            background-image: none;
            position: absolute;
            height: 2px;
            width: 100%;
            background-color: var(--primary);
            transition: var(--transition-base);
        }
        
        .navbar-toggler-icon:nth-child(1) {
            top: 0;
        }
        
        .navbar-toggler-icon:nth-child(2), .navbar-toggler-icon:nth-child(3) {
            top: 50%;
            transform: translateY(-50%);
        }
        
        .navbar-toggler-icon:nth-child(4) {
            bottom: 0;
        }
        
        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon:nth-child(1),
        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon:nth-child(4) {
            opacity: 0;
        }
        
        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon:nth-child(2) {
            transform: rotate(45deg);
        }
        
        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon:nth-child(3) {
            transform: rotate(-45deg);
        }
        
        /* Hero Section */
        .hero-section {
            position: relative;
            background-color: var(--bg-light);
            color: var(--text-dark);
            padding: 7rem 0 5rem;
            overflow: hidden;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            font-size: clamp(2.5rem, 6vw, 4rem);
            font-weight: 800;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            line-height: 1.1;
        }
        
        .hero-title span {
            color: var(--primary);
            position: relative;
            display: inline-block;
        }
        
        .hero-title span::after {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 0;
            width: 100%;
            height: 8px;
            background-color: rgba(var(--primary-rgb), 0.2);
            z-index: -1;
        }
        
        .hero-subtitle {
            font-size: clamp(1.25rem, 2.5vw, 1.5rem);
            margin-bottom: 2rem;
            color: var(--text-muted);
            max-width: 600px;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .hero-image {
            position: relative;
            z-index: 2;
        }
        
        .hero-image img {
            width: 100%;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
        }
        
        .hero-shape {
            position: absolute;
            z-index: 1;
        }
        
        .hero-shape-1 {
            top: -50px;
            right: -100px;
            width: 300px;
            height: 300px;
            background: linear-gradient(45deg, rgba(var(--primary-rgb), 0.1), rgba(var(--primary-rgb), 0.05));
            border-radius: 50%;
            filter: blur(40px);
        }
        
        .hero-shape-2 {
            bottom: -80px;
            left: -100px;
            width: 250px;
            height: 250px;
            background: linear-gradient(45deg, rgba(var(--accent-rgb), 0.1), rgba(var(--accent-rgb), 0.05));
            border-radius: 50%;
            filter: blur(40px);
        }
        
        .hero-clients {
            margin-top: 3rem;
        }
        
        .hero-clients-title {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .hero-clients-logos {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            align-items: center;
        }
        
        .hero-clients-logos img {
            height: 30px;
            opacity: 0.7;
            transition: var(--transition-base);
            filter: grayscale(100%);
        }
        
        .hero-clients-logos img:hover {
            opacity: 1;
            filter: grayscale(0%);
        }
        
        /* Features Section */
        .features-section {
            padding: 6rem 0;
            background-color: var(--white);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            padding-bottom: 1.5rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: var(--border-radius-pill);
        }
        
        .section-subtitle {
            text-align: center;
            color: var(--text-muted);
            max-width: 700px;
            margin: -2rem auto 3rem;
        }
        
        .feature-card {
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-primary);
            opacity: 0;
            z-index: -1;
            transition: var(--transition-slow);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .feature-card:hover::before {
            opacity: 0.03;
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
            border-radius: var(--border-radius-lg);
            font-size: 1.75rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-base);
        }
        
        .feature-card:hover .feature-icon {
            background-color: var(--primary);
            color: var(--primary-text);
            transform: scale(1.1);
        }
        
        .feature-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .feature-text {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }
        
        .feature-link {
            display: inline-flex;
            align-items: center;
            color: var(--primary);
            font-weight: 500;
            transition: var(--transition-base);
        }
        
        .feature-link i {
            margin-left: 0.5rem;
            transition: var(--transition-base);
        }
        
        .feature-link:hover {
            color: var(--primary-dark);
        }
        
        .feature-link:hover i {
            transform: translateX(3px);
        }
        
        /* About Section */
        .about-section {
            padding: 6rem 0;
            background-color: var(--bg-light);
            position: relative;
            overflow: hidden;
        }
        
        .about-shape {
            position: absolute;
            z-index: 1;
        }
        
        .about-shape-1 {
            top: -100px;
            right: -100px;
            width: 300px;
            height: 300px;
            background: linear-gradient(45deg, rgba(var(--primary-rgb), 0.05), rgba(var(--primary-rgb), 0.02));
            border-radius: 50%;
            filter: blur(50px);
        }
        
        .about-content {
            position: relative;
            z-index: 2;
            padding: 2rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .about-title {
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 1rem;
        }
        
        .about-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: var(--border-radius-pill);
        }
        
        .about-text {
            margin-bottom: 2rem;
            color: var(--text-muted);
        }
        
        .about-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-item {
            text-align: center;
            background-color: var(--white);
            padding: 1.5rem 1rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            transition: var(--transition-base);
        }
        
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
            line-height: 1;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .about-image {
            position: relative;
            z-index: 2;
        }
        
        .about-image img {
            width: 100%;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
        }
        
        /* Services Section */
        .services-section {
            padding: 6rem 0;
            background-color: var(--white);
        }
        
        .service-card {
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }
        
        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-primary);
            opacity: 0;
            z-index: -1;
            transition: var(--transition-slow);
        }
        
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .service-card:hover::before {
            opacity: 0.03;
        }
        
        .service-icon {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            transition: var(--transition-base);
        }
        
        .service-card:hover .service-icon {
            transform: scale(1.1);
            color: var(--primary-dark);
        }
        
        .service-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .service-text {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }
        
        /* Projects Section */
        .projects-section {
            padding: 6rem 0;
            background-color: var(--bg-light);
        }
        
        .project-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            background-color: var(--white);
        }
        
        .project-card:hover {
            transform: translateY(-10px);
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
            transition: var(--transition-slow);
        }
        
        .project-card:hover .project-image img {
            transform: scale(1.1);
        }
        
        .project-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, transparent, rgba(0, 0, 0, 0.7));
            display: flex;
            align-items: flex-end;
            padding: 1.5rem;
            opacity: 0;
            transition: var(--transition-base);
        }
        
        .project-card:hover .project-overlay {
            opacity: 1;
        }
        
        .project-content {
            color: var(--white);
        }
        
        .project-title {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--white);
        }
        
        .project-category {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .project-body {
            padding: 1.75rem;
            background-color: var(--white);
        }
        
        /* Testimonials Section */
        .testimonials-section {
            padding: 6rem 0;
            background-color: var(--white);
            position: relative;
            overflow: hidden;
        }
        
        .testimonials-shape {
            position: absolute;
            z-index: 1;
        }
        
        .testimonials-shape-1 {
            top: -100px;
            left: -100px;
            width: 300px;
            height: 300px;
            background: linear-gradient(45deg, rgba(var(--primary-rgb), 0.05), rgba(var(--primary-rgb), 0.02));
            border-radius: 50%;
            filter: blur(50px);
        }
        
        .testimonials-shape-2 {
            bottom: -100px;
            right: -100px;
            width: 300px;
            height: 300px;
            background: linear-gradient(45deg, rgba(var(--accent-rgb), 0.05), rgba(var(--accent-rgb), 0.02));
            border-radius: 50%;
            filter: blur(50px);
        }
        
        .testimonial-card {
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            z-index: 2;
        }
        
        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .testimonial-content {
            position: relative;
            padding-top: 2rem;
            margin-bottom: 1.5rem;
        }
        
        .testimonial-content::before {
            content: '\201C';
            position: absolute;
            top: -20px;
            left: -10px;
            font-size: 5rem;
            color: rgba(var(--primary-rgb), 0.1);
            font-family: Georgia, serif;
            line-height: 1;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
        }
        
        .testimonial-avatar {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius-circle);
            overflow: hidden;
            margin-right: 1rem;
            border: 3px solid var(--primary);
        }
        
        .testimonial-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .testimonial-info h5 {
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
        }
        
        .testimonial-info p {
            margin-bottom: 0;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        /* Team Section */
        .team-section {
            padding: 6rem 0;
            background-color: var(--bg-light);
        }
        
        .team-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            background-color: var(--white);
        }
        
        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .team-image {
            position: relative;
            overflow: hidden;
            height: 300px;
        }
        
        .team-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        
        .team-card:hover .team-image img {
            transform: scale(1.05);
        }
        
        .team-social {
            position: absolute;
            bottom: -50px;
            left: 0;
            width: 100%;
            display: flex;
            justify-content: center;
            gap: 0.75rem;
            padding: 1rem 0;
            background-color: rgba(var(--primary-rgb), 0.9);
            transition: var(--transition-base);
        }
        
        .team-card:hover .team-social {
            bottom: 0;
        }
        
        .team-social-link {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(255, 255, 255, 0.2);
            color: var(--white);
            border-radius: var(--border-radius-circle);
            transition: var(--transition-base);
        }
        
        .team-social-link:hover {
            background-color: var(--white);
            color: var(--primary);
            transform: translateY(-3px);
        }
        
        .team-content {
            padding: 1.75rem;
            text-align: center;
        }
        
        .team-name {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }
        
        .team-position {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        .team-bio {
            color: var(--text-muted);
            font-size: 0.9375rem;
        }
        
        /* Blog Section */
        .blog-section {
            padding: 6rem 0;
            background-color: var(--white);
        }
        
        .blog-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition-base);
            height: 100%;
            background-color: var(--white);
            display: flex;
            flex-direction: column;
        }
        
        .blog-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .blog-image {
            position: relative;
            overflow: hidden;
            height: 220px;
        }
        
        .blog-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        
        .blog-card:hover .blog-image img {
            transform: scale(1.1);
        }
        
        .blog-date {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background-color: var(--primary);
            color: var(--primary-text);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            font-weight: 500;
            z-index: 1;
        }
        
        .blog-content {
            padding: 1.75rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .blog-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
            line-height: 1.4;
        }
        
        .blog-excerpt {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            flex-grow: 1;
        }
        
        .blog-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
            margin-top: auto;
        }
        
        .blog-author {
            display: flex;
            align-items: center;
        }
        
        .blog-author-avatar {
            width: 30px;
            height: 30px;
            border-radius: var(--border-radius-circle);
            overflow: hidden;
            margin-right: 0.5rem;
        }
        
        .blog-author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .blog-author-name {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .blog-category {
            font-size: 0.875rem;
            color: var(--primary);
            font-weight: 500;
        }
        
        /* Clients Section */
        .clients-section {
            padding: 5rem 0;
            background-color: var(--bg-light);
        }
        
        .clients-title {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .clients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 2rem;
            align-items: center;
            justify-items: center;
        }
        
        .client-item {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 80px;
            width: 100%;
            padding: 1rem;
            background-color: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            transition: var(--transition-base);
        }
        
        .client-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .client-item img {
            max-height: 50px;
            max-width: 100%;
            filter: grayscale(100%);
            opacity: 0.7;
            transition: var(--transition-base);
        }
        
        .client-item:hover img {
            filter: grayscale(0%);
            opacity: 1;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 6rem 0;
            background: var(--gradient-primary);
            color: var(--primary-text);
            position: relative;
            overflow: hidden;
        }
        
        .cta-shape {
            position: absolute;
            z-index: 1;
        }
        
        .cta-shape-1 {
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .cta-shape-2 {
            bottom: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .cta-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .cta-title {
            font-size: clamp(2rem, 4vw, 3rem);
            margin-bottom: 1.5rem;
            color: var(--primary-text);
        }
        
        .cta-text {
            font-size: 1.125rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-light {
            background-color: var(--white);
            color: var(--primary);
            border-color: var(--white);
        }
        
        .btn-light:hover {
            background-color: var(--light);
            color: var(--primary-dark);
            border-color: var(--light);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-outline-light {
            color: var(--white);
            border-color: var(--white);
            background-color: transparent;
        }
        
        .btn-outline-light:hover {
            background-color: var(--white);
            color: var(--primary);
            border-color: var(--white);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        /* Contact Section */
        .contact-section {
            padding: 6rem 0;
            background-color: var(--white);
        }
        
        .contact-info {
            padding: 2.5rem;
            background-color: var(--primary);
            color: var(--primary-text);
            border-radius: var(--border-radius-lg);
            height: 100%;
            box-shadow: var(--shadow-primary);
        }
        
        .contact-info h4 {
            color: var(--primary-text);
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 1rem;
        }
        
        .contact-info h4::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: var(--border-radius-pill);
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius-circle);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        
        .contact-text h5 {
            color: var(--primary-text);
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
        }
        
        .contact-text p {
            margin-bottom: 0;
            opacity: 0.9;
        }
        
        .contact-form {
            padding: 2.5rem;
            background-color: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
        }
        
        .contact-form h4 {
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 1rem;
        }
        
        .contact-form h4::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: var(--border-radius-pill);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-control {
            padding: 0.75rem 1.25rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            transition: var(--transition-base);
            font-size: 0.9375rem;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(var(--primary-rgb), 0.25);
        }
        
        .form-label {
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }
        
        /* Footer */
        .footer {
            background-color: var(--dark);
            color: var(--white);
            padding-top: 5rem;
        }
        
        .footer-logo {
            margin-bottom: 1.5rem;
        }
        
        .footer-logo img {
            height: 40px;
        }
        
        .footer-about {
            margin-bottom: 2rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .footer-social {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .footer-social-link {
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius-circle);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            transition: var(--transition-base);
        }
        
        .footer-social-link:hover {
            background-color: var(--primary);
            color: var(--primary-text);
            transform: translateY(-5px);
        }
        
        .footer-title {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            color: var(--white);
            position: relative;
            padding-bottom: 1rem;
        }
        
        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background-color: var(--primary);
            border-radius: var(--border-radius-pill);
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .footer-links li {
            margin-bottom: 0.75rem;
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            transition: var(--transition-base);
            display: flex;
            align-items: center;
        }
        
        .footer-links a:hover {
            color: var(--white);
            transform: translateX(5px);
        }
        
        .footer-links a i {
            margin-right: 0.5rem;
            color: var(--primary);
        }
        
        .footer-contact-item {
            display: flex;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .footer-contact-icon {
            margin-right: 1rem;
            color: var(--primary);
        }
        
        .footer-newsletter p {
            margin-bottom: 1.5rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .footer-newsletter-form {
            display: flex;
            flex-wrap: wrap;
        }
        
        .footer-newsletter-input {
            flex-grow: 1;
            border: none;
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--white);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius) 0 0 var(--border-radius);
            min-width: 150px;
        }
        
        .footer-newsletter-input:focus {
            outline: none;
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .footer-newsletter-button {
            background-color: var(--primary);
            color: var(--primary-text);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            cursor: pointer;
            transition: var(--transition-base);
        }
        
        .footer-newsletter-button:hover {
            background-color: var(--primary-dark);
        }
        
        .footer-bottom {
            background-color: rgba(0, 0, 0, 0.2);
            padding: 1.5rem 0;
            margin-top: 4rem;
        }
        
        .footer-copyright {
            color: rgba(255, 255, 255, 0.7);
        }
        
        .footer-bottom-links {
            display: flex;
            gap: 1.5rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        
        .footer-bottom-links a {
            color: rgba(255, 255, 255, 0.7);
            transition: var(--transition-base);
        }
        
        .footer-bottom-links a:hover {
            color: var(--white);
        }
        
/* WhatsApp Widget - Modified to position on left side */
.whatsapp-box {
    position: fixed;
    bottom: 20px;
    left: 20px; /* Changed from right: 20px; to left: 20px; */
    z-index: 1000;
    font-family: var(--font-primary);
}


        
        .whatsapp-trigger {
            width: 60px;
            height: 60px;
            background-color: #25D366;
            border-radius: 50%;
            border: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            transition: all 0.3s ease;
        }
        
        .whatsapp-trigger:hover {
            transform: scale(1.1);
            background-color: #22c15e;
        }
        
/* Also adjust the content position to open correctly from the left side */
.whatsapp-content {
    position: absolute;
    bottom: 80px;
    left: 0; /* Changed from right: 0; to left: 0; */
    width: 320px;
    background: #E4DDD1;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    display: none;
    overflow: hidden;
}
                .whatsapp-header {
            background: #075E54;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .whatsapp-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .whatsapp-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .whatsapp-profile-info h6 {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
        }
        
        .whatsapp-profile-info small {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .whatsapp-close {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }
        
        .whatsapp-close:hover {
            opacity: 1;
        }
        
        .whatsapp-chat {
            padding: 20px;
            background: url("data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABgAAAAYCAYAAADgdz34AAAAAXNSR0IArs4c6QAAAFBlWElmTU0AKgAAAAgAAgESAAMAAAABAAEAAIdpAAQAAAABAAAAJgAAAAAAA6ABAAMAAAABAAEAAKACAAQAAAABAAAAGKADAAQAAAABAAAAGAAAAAC4L3LcAAAACXBIWXMAAAsTAAALEwEAmpwYAAABWWlUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPHg6eG1wbWV0YSB4bWxuczp4PSJhZG9iZTpuczptZXRhLyIgeDp4bXB0az0iWE1QIENvcmUgNi4wLjAiPgogICA8cmRmOlJERiB4bWxuczpyZGY9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkvMDIvMjItcmRmLXN5bnRheC1ucyMiPgogICAgICA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0iIgogICAgICAgICAgICB4bWxuczp0aWZmPSJodHRwOi8vbnMuYWRvYmUuY29tL3RpZmYvMS4wLyI+CiAgICAgICAgIDx0aWZmOk9yaWVudGF0aW9uPjE8L3RpZmY6T3JpZW50YXRpb24+CiAgICAgIDwvcmRmOkRlc2NyaXB0aW9uPgogICA8L3JkZjpSREY+CjwveDp4bXBtZXRhPgoZXuEHAAAA5klEQVRIDWNgGAW0BIwMDAyM9LKcBY0zEygjGpqLjPNAOQzEGMzEwMBgxsDA0MLAwLiZgYHpJAMDw2mgvBwDA+N/YgyB6WFkYJwENFeEgYHpDQMDQxvQkiYGBsbbQPn/xBiCrIeJgYGpnIGB8RADA0M+0KC9DAwMRcQaAlLPwsDAlAk09A0DA1Mw0JATDAyMPsQaAlLPzMDAWAJ08iwDA6Md0JCHQEMCiDUEWT0bUM6VgYFxPwMDkzPQkNtAQ4KJNQSunpGBUQUoH8DAwLwOaIgjsYag2M7AwDSLXNtHNTMwAABZJTqOKFydkwAAAABJRU5ErkJggg==");
            min-height: 250px;
        }
        
        .chat-time {
            text-align: center;
            color: rgba(0, 0, 0, 0.45);
            font-size: 12.5px;
            margin-bottom: 12px;
        }
        
        .chat-message {
            display: flex;
            justify-content: flex-start;
            margin-bottom: 12px;
        }
        
        .message-bubble {
            background: #ffffff;
            padding: 8px 12px;
            border-radius: 7.5px;
            max-width: 85%;
            box-shadow: 0 1px 1px rgba(0,0,0,0.1);
            position: relative;
        }
        
        .message-bubble:before {
            content: "";
            position: absolute;
            top: 0;
            left: -8px;
            width: 0;
            height: 0;
            border-top: 8px solid #ffffff;
            border-left: 8px solid transparent;
        }
        
        .message-bubble p {
            margin: 0;
            padding: 3px 0;
            color: #303030;
            font-size: 13.5px;
            line-height: 1.4;
        }
        
        .whatsapp-footer {
            padding: 15px;
            background: white;
            border-top: 1px solid rgba(0,0,0,0.08);
        }
        
        .whatsapp-start-btn {
            display: block;
            background: #25D366;
            color: white;
            text-decoration: none;
            padding: 12px;
            text-align: center;
            border-radius: 25px;
            font-weight: 500;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .whatsapp-start-btn:hover {
            background: #22c15e;
            color: white;
            text-decoration: none;
        }
        
        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background-color: var(--primary);
            color: var(--primary-text);
            border-radius: var(--border-radius-circle);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: var(--shadow);
            cursor: pointer;
            transition: var(--transition-base);
            opacity: 0;
            visibility: hidden;
            z-index: var(--z-fixed);
        }
        
        .back-to-top.active {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            background-color: var(--primary-dark);
            transform: translateY(-5px);
            box-shadow: var(--shadow-primary);
        }
        
        /* Preloader */
        .preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }
        
        .preloader.loaded {
            opacity: 0;
            visibility: hidden;
        }
        
        .preloader-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid var(--gray-200);
            border-top-color: var(--primary);
            border-radius: var(--border-radius-circle);
            animation: spin 1s infinite linear;
        }
        
        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
        
        /* Responsive Styles */
        @media (max-width: 1199.98px) {
            .hero-section {
                padding: 6rem 0 4rem;
            }
            
            .section-title {
                margin-bottom: 2.5rem;
            }
            
            .feature-card, .service-card {
                padding: 2rem 1.5rem;
            }
            
            .about-content {
                padding: 1.5rem;
            }
            
            .stat-value {
                font-size: 2rem;
            }
            
            .project-image {
                height: 220px;
            }
            
            .testimonial-card {
                padding: 2rem 1.5rem;
            }
            
            .blog-image {
                height: 200px;
            }
            
            .contact-info, .contact-form {
                padding: 2rem;
            }
            
            .footer {
                padding-top: 4rem;
            }
        }
        
        @media (max-width: 991.98px) {
            .hero-section {
                padding: 5rem 0 3rem;
            }
            
            .hero-image {
                margin-top: 2rem;
            }
            
            .section-title {
                margin-bottom: 2rem;
            }
            
            .feature-card, .service-card {
                margin-bottom: 1.5rem;
            }
            
            .about-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .project-card, .team-card, .blog-card {
                margin-bottom: 1.5rem;
            }
            
            .testimonial-card {
                margin-bottom: 1.5rem;
            }
            
            .contact-info {
                margin-bottom: 2rem;
            }
            
            .footer-widget {
                margin-bottom: 2rem;
            }
            
            .footer-bottom-links {
                justify-content: flex-start;
                margin-top: 1rem;
            }
        }
        
        @media (max-width: 767.98px) {
            .hero-section {
                padding: 4rem 0 2rem;
            }
            
            .hero-title {
                font-size: clamp(2rem, 5vw, 3rem);
            }
            
            .hero-subtitle {
                font-size: clamp(1rem, 2.5vw, 1.25rem);
            }
            
            .section-title {
                margin-bottom: 1.5rem;
            }
            
            .about-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .stat-value {
                font-size: 1.75rem;
            }
            
            .footer-title {
                margin-bottom: 1rem;
            }
            
            .footer-bottom {
                text-align: center;
            }
            
            .footer-bottom-links {
                justify-content: center;
            }
            
            .top-bar {
                font-size: 0.75rem;
            }
            
            .top-bar .social-links a {
                margin-left: 0.5rem;
            }
            
            .clients-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 1.5rem;
            }
        }
        
        @media (max-width: 575.98px) {
            .hero-buttons {
                flex-direction: column;
                gap: 0.75rem;
                width: 100%;
            }
            
            .hero-buttons .btn {
                width: 100%;
            }
            
            .feature-icon, .service-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .about-stats {
                grid-template-columns: 1fr;
            }
            
            .testimonial-avatar {
                width: 50px;
                height: 50px;
            }
            
            .team-image {
                height: 250px;
            }
            
            .contact-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .footer-social-link {
                width: 35px;
                height: 35px;
            }
            
            .back-to-top {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .cta-buttons {
                flex-direction: column;
                gap: 0.75rem;
                width: 100%;
            }
            
            .cta-buttons .btn {
                width: 100%;
            }
            
            .navbar-brand img {
                height: 35px;
            }
            
            .navbar.scrolled .navbar-brand img {
                height: 30px;
            }
            
            .top-bar {
                display: none;
            }
            
            .clients-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
                gap: 1rem;
            }
        }
        
        /* Mobile Responsive WhatsApp */
        @media (max-width: 480px) {
            .whatsapp-content {
                width: calc(100vw - 40px);
                right: -20px;
                bottom: 70px;
            }
            
            .whatsapp-trigger {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
        }
    </style>
</head>
<body class="<?php echo $themeMode == 'dark' ? 'dark-mode' : ''; ?>">
    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="preloader-spinner"></div>
    </div>
    
    <!-- Top Bar -->
    <div class="top-bar d-none d-md-block">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="d-flex flex-wrap align-items-center">
                        <span class="me-3 mb-1 mb-md-0"><i class="fas fa-phone-alt me-2"></i><?php echo htmlspecialchars($contact['phone']); ?></span>
                        <span class="me-3 mb-1 mb-md-0"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($contact['email']); ?></span>
                    </div>
                </div>
                <div class="col-md-6 text-md-end mt-2 mt-md-0">
                    <div class="d-flex justify-content-md-end align-items-center flex-wrap">
                        <span class="me-3 mb-1 mb-md-0" id="current-date-time"></span>
                        <div class="social-links">
                            <?php foreach ($social_media as $social): ?>
                                <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                                    <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top" id="main-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="<?php echo $pageLogo; ?>" alt="<?php echo $pageTitle; ?> Logo">
                <span class="d-none d-md-inline-block ms-2"><?php echo $pageTitle; ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
                <span class="navbar-toggler-icon"></span>
                <span class="navbar-toggler-icon"></span>
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php foreach ($navigation as $nav_item): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == $nav_item['url']) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($nav_item['url']); ?>">
                                <?php if (!empty($nav_item['icon'])): ?>
                                    <i class="<?php echo htmlspecialchars($nav_item['icon']); ?> me-1"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($nav_item['title']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="iletisim.php" class="btn btn-primary btn-sm">Bize Ulaşın</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-shape hero-shape-1"></div>
        <div class="hero-shape hero-shape-2"></div>
        <div class="container position-relative" style="z-index: 5;">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right" data-aos-duration="1000">
                    <div class="hero-content">
                        <h1 class="hero-title">Yenilikçi <span>Yazılım Çözümleri</span> ile İşinizi Geleceğe Taşıyın</h1>
                        <p class="hero-subtitle">Dijital dönüşüm yolculuğunuzda size özel geliştirilen yazılım çözümleri ile işletmenizi bir adım öne çıkarın.</p>
                        <div class="hero-buttons">
                            <a href="#services" class="btn btn-primary btn-lg me-2 mb-2 mb-md-0">Hizmetlerimiz</a>
                            <a href="#contact" class="btn btn-outline-primary btn-lg">İletişime Geçin</a>
                        </div>
                        
                        <div class="hero-clients">
                            <p class="hero-clients-title">Güvenilir İş Ortaklarımız</p>
                            <div class="hero-clients-logos">
                                <?php 
                                // Display first 4 clients in hero section
                                $heroClients = array_slice($clients, 0, 4);
                                foreach ($heroClients as $client): 
                                ?>
                                <img src="<?php echo htmlspecialchars($client['logo']); ?>" alt="<?php echo htmlspecialchars($client['name']); ?>">
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0" data-aos="fade-left" data-aos-duration="1000" data-aos-delay="200">
                    <div class="hero-image">
                        <img src="/assets/images/hero-image.jpg" alt="Yazılım Çözümleri" class="img-fluid">
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Announcement Section -->
    <?php if (isset($announcement) && !empty($announcement)): ?>
    <div class="announcement-section py-3" style="background-color: rgba(var(--primary-rgb), 0.05);">
        <div class="container">
            <div class="d-flex align-items-center">
                <div class="announcement-icon me-3">
                    <i class="fas fa-bullhorn" style="color: var(--primary); font-size: 1.25rem;"></i>
                </div>
                <div class="announcement-content">
                    <marquee behavior="scroll" direction="left" scrollamount="5" onmouseover="this.stop();" onmouseout="this.start();">
                        <?php echo htmlspecialchars($announcement['message']); ?>
                    </marquee>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Neden Bizi Tercih Etmelisiniz?</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Müşterilerimize en iyi hizmeti sunmak için teknoloji ve inovasyonu bir araya getiriyoruz.</p>
            
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-code"></i>
                        </div>
                        <h3 class="feature-title">Modern Teknolojiler</h3>
                        <p class="feature-text">En güncel yazılım teknolojileri ve metodolojileri kullanarak yüksek performanslı çözümler geliştiriyoruz.</p>
                        <a href="#" class="feature-link">Daha Fazla <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4 mb-md-0" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h3 class="feature-title">Uzman Ekip</h3>
                        <p class="feature-text">Alanında uzman yazılım geliştiricileri, tasarımcılar ve proje yöneticilerinden oluşan deneyimli bir ekibe sahibiz.</p>
                        <a href="#" class="feature-link">Daha Fazla <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3 class="feature-title">7/24 Destek</h3>
                        <p class="feature-text">Projeleriniz için kesintisiz teknik destek sağlıyor, sorunlarınıza hızlı çözümler sunuyoruz.</p>
                        <a href="#" class="feature-link">Daha Fazla <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- About Section -->
    <section class="about-section" id="about">
        <div class="about-shape about-shape-1"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0" data-aos="fade-right">
                    <div class="about-image">
                        <img src="/assets/images/about-image.jpg" alt="Hakkımızda" class="img-fluid">
                    </div>
                </div>
                
                <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
                    <div class="about-content">
                        <h2 class="about-title">Biz Kimiz?</h2>
                        <p class="about-text">TechVision Yazılım olarak 2015 yılından bu yana işletmelerin dijital dönüşüm süreçlerinde yanlarında oluyoruz. Web ve mobil uygulama geliştirme, kurumsal yazılım çözümleri, e-ticaret sistemleri ve dijital pazarlama alanlarında uzmanlaşmış ekibimizle müşterilerimize değer katıyoruz.</p>
                        <p class="about-text">Misyonumuz, işletmelerin teknolojik ihtiyaçlarını anlayarak, onlara özel, yenilikçi ve sürdürülebilir çözümler sunmaktır. Her projede müşteri memnuniyetini ön planda tutarak, uzun vadeli iş ortaklıkları kurmayı hedefliyoruz.</p>
                        
                        <div class="about-stats">
                            <?php foreach ($stats as $stat): ?>
                            <div class="stat-item">
                                <div class="stat-value" data-count="<?php echo htmlspecialchars($stat['value']); ?>">0</div>
                                <div class="stat-label"><?php echo htmlspecialchars($stat['label']); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="d-flex flex-wrap">
                            <a href="hakkimizda.php" class="btn btn-primary me-3 mb-2">Daha Fazla Bilgi</a>
                            <a href="iletisim.php" class="btn btn-outline-primary mb-2">İletişime Geçin</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Services Section -->
    <section class="services-section" id="services">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Hizmetlerimiz</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">İşletmenizin ihtiyaçlarına özel yazılım çözümleri sunuyoruz.</p>
            
            <div class="row">
                <?php foreach ($services as $index => $service): ?>
                <div class="col-md-6 col-lg-4 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="<?php echo htmlspecialchars($service['icon']); ?>"></i>
                        </div>
                        <h3 class="service-title"><?php echo htmlspecialchars($service['title']); ?></h3>
                        <p class="service-text"><?php echo htmlspecialchars($service['description']); ?></p>
                        <a href="hizmet-detay.php?id=<?php echo $service['id']; ?>" class="feature-link">Detaylı Bilgi <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up" data-aos-delay="700">
                <a href="hizmetlerimiz.php" class="btn btn-primary">Tüm Hizmetlerimiz</a>
            </div>
        </div>
    </section>
    
    <!-- Projects Section -->
    <section class="projects-section" id="projects">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Projelerimiz</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Başarıyla tamamladığımız bazı projelerimiz.</p>
            
            <div class="row">
                <?php foreach ($projects as $index => $project): ?>
                <div class="col-md-6 col-lg-4 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <div class="project-card">
                        <div class="project-image">
                            <img src="<?php echo htmlspecialchars($project['image']); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>">
                            <div class="project-overlay">
                                <div class="project-content">
                                    <h4 class="project-title"><?php echo htmlspecialchars($project['title']); ?></h4>
                                    <p class="project-category"><?php echo htmlspecialchars($project['category']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="project-body">
                            <p><?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...</p>
                            <a href="proje-detay.php?id=<?php echo $project['id']; ?>" class="btn btn-outline-primary btn-sm">Detayları Gör</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up" data-aos-delay="700">
                <a href="projelerimiz.php" class="btn btn-primary">Tüm Projelerimiz</a>
            </div>
        </div>
    </section>
    
    <!-- Testimonials Section -->
    <section class="testimonials-section" id="testimonials">
        <div class="testimonials-shape testimonials-shape-1"></div>
        <div class="testimonials-shape testimonials-shape-2"></div>
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Müşteri Yorumları</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Müşterilerimizin bizimle çalışma deneyimleri.</p>
            
            <div class="row">
                <?php foreach ($testimonials as $index => $testimonial): ?>
                <div class="col-md-6 col-lg-3 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <p><?php echo htmlspecialchars($testimonial['content']); ?></p>
                        </div>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar">
                                <img src="<?php echo htmlspecialchars($testimonial['image']); ?>" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                            </div>
                            <div class="testimonial-info">
                                <h5><?php echo htmlspecialchars($testimonial['name']); ?></h5>
                                <p><?php echo htmlspecialchars($testimonial['title']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                            </div>
        </div>
    </section>
    
    <!-- Team Section -->
    <section class="team-section" id="team">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Ekibimiz</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Başarımızın arkasındaki uzman kadromuz.</p>
            
            <div class="row">
                <?php foreach ($team as $index => $member): ?>
                <div class="col-md-6 col-lg-3 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <div class="team-card">
                        <div class="team-image">
                            <img src="<?php echo htmlspecialchars($member['image']); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                            <div class="team-social">
                                <?php if (!empty($member['linkedin'])): ?>
                                <a href="<?php echo htmlspecialchars($member['linkedin']); ?>" class="team-social-link" target="_blank">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($member['twitter'])): ?>
                                <a href="<?php echo htmlspecialchars($member['twitter']); ?>" class="team-social-link" target="_blank">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($member['github'])): ?>
                                <a href="<?php echo htmlspecialchars($member['github']); ?>" class="team-social-link" target="_blank">
                                    <i class="fab fa-github"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="team-content">
                            <h4 class="team-name"><?php echo htmlspecialchars($member['name']); ?></h4>
                            <p class="team-position"><?php echo htmlspecialchars($member['position']); ?></p>
                            <p class="team-bio"><?php echo htmlspecialchars(substr($member['bio'], 0, 100)); ?>...</p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up" data-aos-delay="500">
                <a href="ekibimiz.php" class="btn btn-primary">Tüm Ekibimiz</a>
            </div>
        </div>
    </section>
    
    <!-- Blog Section -->
    <section class="blog-section" id="blog">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Blog</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Teknoloji dünyasından son haberler ve bilgiler.</p>
            
            <div class="row">
                <?php foreach ($news as $index => $article): ?>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                    <div class="blog-card">
                        <div class="blog-image">
                            <img src="<?php echo htmlspecialchars($article['image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                            <div class="blog-date"><?php echo date('d M Y', strtotime($article['date'])); ?></div>
                        </div>
                        <div class="blog-content">
                            <h3 class="blog-title"><?php echo htmlspecialchars($article['title']); ?></h3>
                            <p class="blog-excerpt"><?php echo htmlspecialchars(substr($article['description'], 0, 120)); ?>...</p>
                            <a href="blog-detay.php?id=<?php echo $article['id']; ?>" class="btn btn-outline-primary btn-sm">Devamını Oku</a>
                        </div>
                        <div class="blog-footer">
                            <div class="blog-author">
                                <div class="blog-author-avatar">
                                    <img src="/assets/images/author.jpg" alt="Yazar">
                                </div>
                                <span class="blog-author-name"><?php echo htmlspecialchars($article['author'] ?? 'TechVision Ekibi'); ?></span>
                            </div>
                            <span class="blog-category"><?php echo htmlspecialchars($article['category'] ?? 'Teknoloji'); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up" data-aos-delay="400">
                <a href="blog.php" class="btn btn-primary">Tüm Yazılar</a>
            </div>
        </div>
    </section>
    
    <!-- Clients Section -->
    <section class="clients-section" id="clients">
        <div class="container">
            <h2 class="clients-title" data-aos="fade-up">Müşterilerimiz ve İş Ortaklarımız</h2>
            
            <div class="clients-grid" data-aos="fade-up" data-aos-delay="100">
                <?php foreach ($clients as $client): ?>
                <div class="client-item">
                    <img src="<?php echo htmlspecialchars($client['logo']); ?>" alt="<?php echo htmlspecialchars($client['name']); ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-shape cta-shape-1"></div>
        <div class="cta-shape cta-shape-2"></div>
        <div class="container">
            <div class="cta-content" data-aos="fade-up">
                <h2 class="cta-title">Projeniz için Hemen Teklif Alın</h2>
                <p class="cta-text">İşletmenizin dijital dönüşüm yolculuğunda size özel çözümler sunalım. Hemen iletişime geçin, projenizi birlikte hayata geçirelim.</p>
                <div class="cta-buttons">
                    <a href="iletisim.php" class="btn btn-light btn-lg">İletişime Geçin</a>
                    <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $contact['phone']); ?>" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-phone-alt me-2"></i> <?php echo htmlspecialchars($contact['phone']); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Contact Section -->
    <section class="contact-section" id="contact">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">İletişim</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Sorularınız veya projeleriniz için bizimle iletişime geçin.</p>
            
            <div class="row">
                <div class="col-lg-5 mb-4 mb-lg-0" data-aos="fade-right">
                    <div class="contact-info">
                        <h4>İletişim Bilgilerimiz</h4>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h5>Adres</h5>
                                <p><?php echo nl2br(htmlspecialchars($contact['address'])); ?></p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h5>Telefon</h5>
                                <p><?php echo htmlspecialchars($contact['phone']); ?></p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-text">
                                <h5>E-posta</h5>
                                <p><?php echo htmlspecialchars($contact['email']); ?></p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-text">
                                <h5>Çalışma Saatleri</h5>
                                <p><?php echo htmlspecialchars($contact['hours']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7" data-aos="fade-left" data-aos-delay="200">
                    <div class="contact-form">
                        <h4>Bize Mesaj Gönderin</h4>
                        <form id="contactForm" action="process-contact.php" method="post">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="name" class="form-label">Adınız Soyadınız</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="email" class="form-label">E-posta Adresiniz</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            <div class="form-group mt-3">
                                <label for="subject" class="form-label">Konu</label>
                                <input type="text" class="form-control" id="subject" name="subject" required>
                            </div>
                            <div class="form-group mt-3">
                                <label for="message" class="form-label">Mesajınız</label>
                                <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                            </div>
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">Mesaj Gönder</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-5 mb-lg-0">
                    <div class="footer-logo">
                        <img src="<?php echo $pageLogo; ?>" alt="<?php echo $pageTitle; ?> Logo">
                    </div>
                    <div class="footer-about">
                        <p><?php echo htmlspecialchars($site['description_short'] ?? 'TechVision Yazılım olarak işletmenizin dijital dönüşüm sürecinde yanınızdayız. Web ve mobil uygulama geliştirme, kurumsal yazılım çözümleri ve dijital pazarlama alanlarında uzman ekibimizle hizmetinizdeyiz.'); ?></p>
                    </div>
                    <div class="footer-social">
                        <?php foreach ($social_media as $social): ?>
                            <a href="<?php echo htmlspecialchars($social['url']); ?>" class="footer-social-link" target="_blank" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                                <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-5 mb-md-0">
                    <h5 class="footer-title">Hızlı Bağlantılar</h5>
                    <ul class="footer-links">
                        <?php foreach ($navigation as $nav_item): ?>
                            <li>
                                <a href="<?php echo htmlspecialchars($nav_item['url']); ?>">
                                    <?php if (!empty($nav_item['icon'])): ?>
                                        <i class="<?php echo htmlspecialchars($nav_item['icon']); ?>"></i>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($nav_item['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-5 mb-md-0">
                    <h5 class="footer-title">Hizmetlerimiz</h5>
                    <ul class="footer-links">
                        <?php 
                        // Display first 5 services in footer
                        $footerServices = array_slice($services, 0, 5);
                        foreach ($footerServices as $service): 
                        ?>
                        <li>
                            <a href="hizmet-detay.php?id=<?php echo $service['id']; ?>">
                                <i class="<?php echo htmlspecialchars($service['icon']); ?>"></i>
                                <?php echo htmlspecialchars($service['title']); ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">İletişim</h5>
                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <?php echo htmlspecialchars($contact['address_short'] ?? substr($contact['address'], 0, 50) . '...'); ?>
                        </div>
                    </div>
                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <?php echo htmlspecialchars($contact['phone']); ?>
                        </div>
                    </div>
                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <?php echo htmlspecialchars($contact['email']); ?>
                        </div>
                    </div>
                    
                    <h5 class="footer-title mt-4">Bülten</h5>
                    <div class="footer-newsletter">
                        <p>Teknoloji dünyasındaki son gelişmelerden haberdar olmak için bültenimize abone olun.</p>
                        <form class="footer-newsletter-form">
                            <input type="email" class="footer-newsletter-input" placeholder="E-posta adresiniz" required>
                            <button type="submit" class="footer-newsletter-button">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="footer-copyright">
                            <?php echo $pageCopyright; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="footer-bottom-links">
                            <a href="gizlilik-politikasi.php">Gizlilik Politikası</a>
                            <a href="kullanim-kosullari.php">Kullanım Koşulları</a>
                            <a href="cerez-politikasi.php">Çerez Politikası</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- WhatsApp Widget -->
    <?php if (isset($whatsapp) && !empty($whatsapp) && isset($whatsapp['active']) && $whatsapp['active'] == 1): ?>
    <div class="whatsapp-box">
        <button class="whatsapp-trigger" id="whatsappTrigger">
            <i class="fab fa-whatsapp"></i>
        </button>
        <div class="whatsapp-content" id="whatsappContent">
            <div class="whatsapp-header">
                <div class="whatsapp-profile">
                    <img src="<?php echo htmlspecialchars($whatsapp['profile_image'] ?? '/assets/images/profile.jpg'); ?>" alt="TechVision Destek">
                    <div class="whatsapp-profile-info">
                        <h6 class="text-white"><?php echo htmlspecialchars($whatsapp['name'] ?? 'TechVision Destek'); ?></h6>
                        <small class="text-white-50">Çevrimiçi</small>
                    </div>
                </div>
                <button class="whatsapp-close" id="whatsappClose">&times;</button>
            </div>
            <div class="whatsapp-chat">
                <div class="chat-time"><?php echo date('H:i'); ?></div>
                <div class="chat-message">
                    <div class="message-bubble">
                        <p><?php echo htmlspecialchars($whatsapp['greeting'] ?? $whatsapp['message'] ?? 'Merhaba 👋 Size nasıl yardımcı olabiliriz?'); ?></p>
                    </div>
                </div>
            </div>
            <div class="whatsapp-footer">
                <a href="https://wa.me/<?php echo htmlspecialchars(str_replace(['+', ' ', '-'], '', $whatsapp['phone'] ?? '')); ?>?text=<?php echo urlencode($whatsapp['default_message'] ?? 'Merhaba, web siteniz üzerinden yazıyorum. Bilgi almak istiyorum.'); ?>" class="whatsapp-start-btn" target="_blank">
                    <i class="fab fa-whatsapp me-2"></i> Sohbeti Başlat
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Back to Top Button -->
    <div class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10.2.0/swiper-bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Preloader
            setTimeout(function() {
                document.getElementById('preloader').classList.add('loaded');
            }, 800);
            
            // Initialize AOS
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                mirror: false,
                disable: window.innerWidth < 768 // Disable on mobile for better performance
            });
            
            // Navbar Scroll
            const navbar = document.getElementById('main-navbar');
            window.addEventListener('scroll', function() {
                if (window.scrollY > 100) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            });
            
            // Current Date and Time
            function updateDateTime() {
                const now = new Date();
                const options = {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                };
                const dateTimeElement = document.getElementById('current-date-time');
                if (dateTimeElement) {
                    dateTimeElement.textContent = now.toLocaleDateString('tr-TR', options);
                }
            }
            updateDateTime();
            setInterval(updateDateTime, 60000);
            
            // Counter Animation
            const counterElements = document.querySelectorAll('.stat-value');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        const countTo = parseInt(target.getAttribute('data-count'));
                        let count = 0;
                        const interval = setInterval(() => {
                            count += Math.ceil(countTo / 50);
                            if (count >= countTo) {
                                target.textContent = countTo.toLocaleString();
                                clearInterval(interval);
                            } else {
                                target.textContent = count.toLocaleString();
                            }
                        }, 30);
                        observer.unobserve(target);
                    }
                });
            }, { threshold: 0.5 });
            
            counterElements.forEach(counter => {
                observer.observe(counter);
            });
            
            // WhatsApp Widget
            const whatsappTrigger = document.getElementById('whatsappTrigger');
            const whatsappContent = document.getElementById('whatsappContent');
            const whatsappClose = document.getElementById('whatsappClose');
            
            if (whatsappTrigger && whatsappContent && whatsappClose) {
                whatsappTrigger.addEventListener('click', function() {
                    whatsappContent.style.display = whatsappContent.style.display === 'block' ? 'none' : 'block';
                });
                
                whatsappClose.addEventListener('click', function() {
                    whatsappContent.style.display = 'none';
                });
            }
            
            // Back to Top Button
            const backToTopButton = document.getElementById('backToTop');
            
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
            
            // Contact Form Validation
            const contactForm = document.getElementById('contactForm');
            
            if (contactForm) {
                contactForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Simple validation
                    const name = document.getElementById('name').value;
                    const email = document.getElementById('email').value;
                    const subject = document.getElementById('subject').value;
                    const message = document.getElementById('message').value;
                    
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
                    
                    // Submit form
                    this.submit();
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
            
            // Initialize Swiper for testimonials if needed
            if (document.querySelector('.testimonials-slider')) {
                new Swiper('.testimonials-slider', {
                    slidesPerView: 1,
                    spaceBetween: 30,
                    pagination: {
                        el: '.swiper-pagination',
                        clickable: true,
                    },
                    breakpoints: {
                        640: {
                            slidesPerView: 1,
                        },
                        768: {
                            slidesPerView: 2,
                        },
                        1024: {
                            slidesPerView: 3,
                        },
                    },
                    autoplay: {
                        delay: 5000,
                    },
                });
            }
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const target = document.querySelector(this.getAttribute('href'));
                    
                    if (target) {
                        e.preventDefault();
                        
                        window.scrollTo({
                            top: target.offsetTop - 80, // Adjust for fixed header
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });
    </script>
    <script>
        // Theme Mode Switcher
function setThemeMode(mode) {
    if (mode === 'dark') {
        document.body.classList.add('dark-mode');
        localStorage.setItem('theme_mode', 'dark');
    } else {
        document.body.classList.remove('dark-mode');
        localStorage.setItem('theme_mode', 'light');
    }
}

// Check for saved theme mode preference
const savedThemeMode = localStorage.getItem('theme_mode') || '<?php echo $themeMode; ?>';
setThemeMode(savedThemeMode);

// Theme mode toggle event listeners
document.querySelectorAll('.dropdown-item[href*="theme_mode"]').forEach(item => {
    item.addEventListener('click', function(e) {
        const mode = this.getAttribute('href').includes('dark') ? 'dark' : 'light';
        setThemeMode(mode);
    });
});

// Check for system preference if no saved preference
if (!localStorage.getItem('theme_mode')) {
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
    if (prefersDarkScheme.matches) {
        setThemeMode('dark');
    }
    
    // Listen for changes to the prefers-color-scheme media query
    prefersDarkScheme.addEventListener('change', (mediaQuery) => {
        const newMode = mediaQuery.matches ? 'dark' : 'light';
        setThemeMode(newMode);
    });
}
    </script>
</body>
</html>
                