<?php
// Veritabanı bağlantısını dahil et
require 'database.php';
date_default_timezone_set('Europe/Istanbul');

// Önbellekleme sistemi (Basit dosya tabanlı)
$cacheFile = __DIR__ . '/cache/index_data.json';
$cacheTime = 60; // 1 dakika (saniye cinsinden)

// Önbellek kontrolü
$data = null;
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
    $data = json_decode(file_get_contents($cacheFile), true);
}

if (!$data) {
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

    // Use status instead of active for announcement
    $announcement = fetchData($conn, "SELECT * FROM announcement WHERE status = 1 ORDER BY priority DESC, id DESC LIMIT 1");

    // Check if advertisement table has active column
    $advertisementQuery = "SELECT * FROM advertisement";
    $columnCheck = safeQuery($conn, "SHOW COLUMNS FROM advertisement LIKE 'active'");
    if ($columnCheck && $columnCheck->num_rows > 0) {
        $advertisementQuery .= " WHERE active = 1";
    }
    $advertisementQuery .= " ORDER BY id DESC LIMIT 3";
    $advertisements = fetchData($conn, $advertisementQuery, true);

    // Check if quick_links table has active and priority columns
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

    // Use status instead of active for news
    $newsQuery = "SELECT * FROM news WHERE status = 2";
    $featuredCheck = safeQuery($conn, "SHOW COLUMNS FROM news LIKE 'featured'");
    if ($featuredCheck && $featuredCheck->num_rows > 0) {
        $newsQuery .= " ORDER BY featured DESC, date DESC";
    } else {
        $newsQuery .= " ORDER BY date DESC";
    }
    $newsQuery .= " LIMIT 6";
    $news = fetchData($conn, $newsQuery, true);

    // Check if events table has active column
    $eventsQuery = "SELECT * FROM events";
    $eventsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM events LIKE 'active'");
    if ($eventsActiveCheck && $eventsActiveCheck->num_rows > 0) {
        $eventsQuery .= " WHERE active = 1 AND date >= CURDATE()";
    } else {
        $eventsQuery .= " WHERE date >= CURDATE()";
    }
    $eventsQuery .= " ORDER BY date ASC LIMIT 3";
    $events = fetchData($conn, $eventsQuery, true);

    // Check if gallery table has active and priority columns
    $galleryQuery = "SELECT DISTINCT * FROM gallery";
    $galleryActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM gallery LIKE 'active'");
    if ($galleryActiveCheck && $galleryActiveCheck->num_rows > 0) {
        $galleryQuery .= " WHERE active = 1";
    }
    $galleryPriorityCheck = safeQuery($conn, "SHOW COLUMNS FROM gallery LIKE 'priority'");
    if ($galleryPriorityCheck && $galleryPriorityCheck->num_rows > 0) {
        $galleryQuery .= " ORDER BY priority DESC, id DESC";
    } else {
        $galleryQuery .= " ORDER BY id DESC";
    }
    $galleryQuery .= " LIMIT 8";
    $galleryRaw = fetchData($conn, $galleryQuery, true);

    // Tekrar eden kayıtları filtrele ve geçersiz resimleri temizle (ID bazlı)
    $gallery = [];
    $seenIds = [];
    if (is_array($galleryRaw)) {
        foreach ($galleryRaw as $item) {
            $itemId = isset($item['id']) ? $item['id'] : md5($item['full'] ?? $item['thumb'] ?? '');
            
            // Tekrar kontrolü
            if (in_array($itemId, $seenIds)) {
                continue;
            }
            
            // Resim dosyası kontrolü - sadece geçerli resimleri göster
            // Not: Dosya sistemi kontrolü yavaşlatabilir, önbellekleme ile bu sorun çözülür
            
            $seenIds[] = $itemId;
            $gallery[] = $item;
        }
    }

    $stats = fetchData($conn, "SELECT * FROM stats ORDER BY id ASC", true);

    // Check if projects table has active and priority columns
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
    $projectsQuery .= " LIMIT 3";
    $projects = fetchData($conn, $projectsQuery, true);

    // Check if testimonials table has active and priority columns
    $testimonialsQuery = "SELECT * FROM testimonials";
    $testimonialsActiveCheck = safeQuery($conn, "SHOW COLUMNS FROM testimonials LIKE 'active'");
    if ($testimonialsActiveCheck && $testimonialsActiveCheck->num_rows > 0) {
        $testimonialsQuery .= " WHERE active = 1";
    }
    $testimonialsPriorityCheck = safeQuery($conn, "SHOW COLUMNS FROM testimonials LIKE 'priority'");
    if ($testimonialsPriorityCheck && $testimonialsPriorityCheck->num_rows > 0) {
        $testimonialsQuery .= " ORDER BY priority DESC, id DESC";
    } else {
        $testimonialsQuery .= " ORDER BY id DESC";
    }
    $testimonialsQuery .= " LIMIT 4";
    $testimonials = fetchData($conn, $testimonialsQuery, true);

    // Verileri diziye topla
    $data = [
        'site' => $site,
        'contact' => $contact,
        'social_media' => $social_media,
        'president' => $president,
        'whatsapp' => $whatsapp,
        'announcement' => $announcement,
        'advertisements' => $advertisements,
        'quick_links' => $quick_links,
        'navigation' => $navigation,
        'news' => $news,
        'events' => $events,
        'gallery' => $gallery,
        'stats' => $stats,
        'projects' => $projects,
        'testimonials' => $testimonials
    ];

    // Önbellek klasörü yoksa oluştur
    if (!file_exists(__DIR__ . '/cache')) {
        mkdir(__DIR__ . '/cache', 0755, true);
    }

    // Verileri önbelleğe kaydet
    file_put_contents($cacheFile, json_encode($data));
}

// Verileri değişkenlere ata
extract($data);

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

// Renk fonksiyonlarını sadece data cache'den gelmediyse veya tema renklerini yeniden hesaplamak için kullanabiliriz.
// Ancak burada tema renkleri dinamik olduğu için her seferinde hesaplamak yerine cache'e dahil edilebilir.
// Şimdilik fonksiyonları koruyalım, ilerde optimize edilebilir.

function adjustBrightness($hex, $steps) {
    // Hex rengi RGB'ye dönüştür - format düzeltildi
    if (strlen($hex) == 4) {
        // #RGB formatını #RRGGBB formatına dönüştür
        $r = hexdec(substr($hex, 1, 1).substr($hex, 1, 1));
        $g = hexdec(substr($hex, 2, 1).substr($hex, 2, 1));
        $b = hexdec(substr($hex, 3, 1).substr($hex, 3, 1));
    } else {
        // #RRGGBB formatı
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
    }
    
    // RGB değerlerini ayarla
    $r = max(0, min(255, $r + $steps * 2.55));
    $g = max(0, min(255, $g + $steps * 2.55));
    $b = max(0, min(255, $b + $steps * 2.55));
    
    // RGB'yi hex'e dönüştür - format düzeltildi
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

function getContrastColor($hexColor) {
    // Hex rengi RGB'ye dönüştür - format düzeltildi
    if (strlen($hexColor) == 4) {
        // #RGB formatını #RRGGBB formatına dönüştür
        $r = hexdec(substr($hexColor, 1, 1).substr($hexColor, 1, 1));
        $g = hexdec(substr($hexColor, 2, 1).substr($hexColor, 2, 1));
        $b = hexdec(substr($hexColor, 3, 1).substr($hexColor, 3, 1));
    } else {
        // #RRGGBB formatı
        $r = hexdec(substr($hexColor, 1, 2));
        $g = hexdec(substr($hexColor, 3, 2));
        $b = hexdec(substr($hexColor, 5, 2));
    }
    
    // Parlaklık hesapla (0.299*R + 0.587*G + 0.114*B)
    $brightness = 0.299 * $r + 0.587 * $g + 0.114 * $b;
    
    // Parlaklık 128'den büyükse siyah, değilse beyaz döndür
    return ($brightness > 128) ? '#000000' : '#ffffff';
}

// Logo rengini analiz et ve tema renklerini belirle - sadece data cache'den gelmediyse
if (!isset($data) && isset($site['logo']) && !empty($site['logo'])) {
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . htmlspecialchars($site['logo']);
    if (file_exists($logoPath)) {
        try {
            // Logo dosyasını yükle
            $imageContent = @file_get_contents($logoPath);
            if ($imageContent !== false) {
                $image = @imagecreatefromstring($imageContent);
                if ($image) {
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
                            
                            // Format düzeltildi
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
                            // Hex rengi RGB'ye dönüştür - format düzeltildi
                            $aR = hexdec(substr($a, 1, 2));
                            $aG = hexdec(substr($a, 3, 2));
                            $aB = hexdec(substr($a, 5, 2));
                            
                            $bR = hexdec(substr($b, 1, 2));
                            $bG = hexdec(substr($b, 3, 2));
                            $bB = hexdec(substr($b, 5, 2));
                            
                            // Parlaklık hesapla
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
                }
            }
        } catch (Exception $e) {
            // Hata durumunda varsayılan renkleri kullan
            error_log("Error extracting colors from logo: " . $e->getMessage());
        }
    }
}

// Sayfa başlığını belirle
$pageTitle = isset($site['title']) && !empty($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği';

// Sayfa açıklamasını belirle
$pageDescription = isset($site['description']) && !empty($site['description']) ? htmlspecialchars($site['description']) : 'Hacıkışla Köyü Derneği resmi web sitesi';

// Sayfa anahtar kelimelerini belirle
$pageKeywords = isset($site['keywords']) && !empty($site['keywords']) ? htmlspecialchars($site['keywords']) : 'dernek, köy, yardım, dayanışma, hacıkışla';

// Sayfa yazarını belirle
$pageAuthor = isset($site['author']) && !empty($site['author']) ? htmlspecialchars($site['author']) : 'Dernek Yönetimi';

// Sayfa favicon'unu belirle
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? htmlspecialchars($site['favicon']) : '/system/image/logo-png.png';

// Sayfa logosunu belirle
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? htmlspecialchars($site['logo']) : '/system/image/logo-png.png';

// Sayfa telif hakkı metnini belirle
$pageCopyright = isset($site['copyright']) && !empty($site['copyright']) ? htmlspecialchars($site['copyright']) : '© ' . date('Y') . ' Hacıkışla Köyü Derneği. Tüm Hakları Saklıdır.';

// Sayfa versiyonunu belirle (önbellek kontrolü için)
$pageVersion = isset($site['version']) && !empty($site['version']) ? htmlspecialchars($site['version']) : '1.0.0';

// Sayfa dilini belirle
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

// Sayfa yükleme zamanını ölç
$pageLoadStart = microtime(true);

// RGB değerlerini hesapla - güvenli fonksiyon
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

// RGB değerlerini hesapla - format düzeltildi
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
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="<?php echo $pageKeywords; ?>">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo $pageDescription; ?>">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?>">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/twitter-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $pageFavicon; ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $pageFavicon; ?>" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $pageFavicon; ?>">
    
    <!-- JSON-LD Schema -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "NGO",
      "name": "Hacıkışla Köyü Derneği",
      "url": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>",
      "logo": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/system/image/logo-png.png",
      "description": "<?php echo $pageDescription; ?>",
      "address": {
        "@type": "PostalAddress",
        "addressLocality": "Hendek",
        "addressRegion": "Sakarya",
        "addressCountry": "TR"
      },
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "+905557067681",
        "contactType": "customer service",
        "areaServed": "TR",
        "availableLanguage": "Turkish"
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
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lightgallery.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lg-zoom.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/css/lg-thumbnail.css" rel="stylesheet">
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

        /* Modern Hero Section */
        .hero-section {
            position: relative;
            padding: 8rem 0 6rem;
            overflow: hidden;
            background: linear-gradient(180deg, rgba(var(--primary-rgb), 0.03) 0%, transparent 100%);
        }

        .hero-blob {
            position: absolute;
            z-index: -1;
            filter: blur(80px);
            opacity: 0.4;
        }

        .hero-title {
            font-size: clamp(3rem, 6vw, 4.5rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: var(--text-secondary);
            margin-bottom: 2.5rem;
            font-weight: 500;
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

        .hero-image-wrapper {
            position: relative;
            z-index: 1;
        }

        .hero-image {
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            transform: perspective(1000px) rotateY(-5deg);
            transition: transform 0.5s ease;
        }

        .hero-image:hover {
            transform: perspective(1000px) rotateY(0deg);
        }

        /* Modern Cards */
        .feature-card, .project-card, .news-card, .event-card, .gallery-item {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            border: 1px solid rgba(0, 0, 0, 0.05);
            padding: 2rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .feature-card:hover, .project-card:hover, .news-card:hover, .event-card:hover, .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(var(--primary-rgb), 0.1);
        }

        .feature-icon {
            width: 64px;
            height: 64px;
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

        .feature-card:hover .feature-icon {
            background: var(--primary);
            color: white;
            transform: scale(1.1) rotate(5deg);
        }

        .section-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            display: block; /* inline-block yerine block */
            width: 100%;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 80px; /* Sabit genişlik */
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
            margin: 0.5rem auto 0; /* Ortala */
            opacity: 0.5;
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
        
        /* Mobile Menu Fix */
        .navbar-toggler {
            border: none;
            padding: 0;
        }
        
        .navbar-toggler:focus {
            box-shadow: none;
        }
        
        /* Event Card Specifics */
        .event-card { padding: 0; display: flex; flex-direction: column; }
        .event-header { display: flex; align-items: center; padding: 1.5rem; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .event-date {
            min-width: 70px; height: 70px; background: rgba(var(--primary-rgb), 0.1); color: var(--primary);
            border-radius: var(--radius-lg); display: flex; flex-direction: column; align-items: center; justify-content: center; margin-right: 1rem;
        }
        .event-day { font-size: 1.5rem; font-weight: 800; line-height: 1; }
        .event-month { font-size: 0.75rem; text-transform: uppercase; font-weight: 600; }
        .event-content { padding: 1.5rem; flex-grow: 1; }
        .event-footer { padding: 1.5rem; border-top: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        
        /* Project Card Specifics */
        .project-card { padding: 0; }
        .project-image { height: 240px; position: relative; overflow: hidden; }
        .project-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .project-card:hover .project-image img { transform: scale(1.1); }
        .project-body { padding: 1.5rem; }
        
        /* News Card Specifics */
        .news-card { padding: 0; display: flex; flex-direction: column; }
        .news-image { height: 200px; position: relative; overflow: hidden; }
        .news-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .news-card:hover .news-image img { transform: scale(1.1); }
        .news-content { padding: 1.5rem; flex-grow: 1; }
        .news-footer { padding: 1.5rem; border-top: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        
        /* Gallery */
        .gallery-item { padding: 0; height: 250px; cursor: pointer; }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .gallery-item:hover img { transform: scale(1.1); }
    </style>
    <script>
        // Kırık resimleri içeren öğeyi gizle (Erken yüklenmesi için head içinde)
        function hideBrokenItem(img) {
            const col = img.closest('[class*="col-"]');
            if (col) {
                col.style.display = 'none';
            }
        }
    </script>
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

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-blob blob-1" style="top: 10%; left: -10%; width: 500px; height: 500px; background: var(--primary); border-radius: 50%;"></div>
        <div class="hero-blob blob-2" style="bottom: 10%; right: -10%; width: 400px; height: 400px; background: var(--secondary); border-radius: 50%;"></div>
        
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6 order-2 order-lg-1" data-aos="fade-up">
                    <h1 class="hero-title">Hacıkışla Köyü Derneği</h1>
                    <p class="hero-subtitle">Köyümüzün gelişimi ve dayanışması için 1998'den beri hizmetinizdeyiz.</p>
                    <div class="d-flex gap-3">
                        <a href="projeler.php" class="btn btn-modern btn-modern-primary">Projelerimizi Keşfet</a>
                        <a href="iletisim.php" class="btn btn-outline-secondary rounded-pill px-4 py-3 fw-bold">İletişime Geç</a>
                    </div>
                </div>
                <div class="col-lg-6 order-1 order-lg-2" data-aos="fade-left">
                    <div class="hero-image-wrapper">
                        <img src="https://t4.ftcdn.net/jpg/00/86/42/77/360_F_86427750_nhEaytItSBlW1hVQNRBx9fSGgxxamJ4Q.jpg" alt="Hacıkışla Köyü" class="img-fluid hero-image w-100">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-hand-holding-heart"></i></div>
                        <h3>Dayanışma</h3>
                        <p class="text-muted">Köyümüz sakinleri arasında dayanışmayı güçlendiriyor, ihtiyaç sahiplerine destek oluyoruz.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-project-diagram"></i></div>
                        <h3>Projeler</h3>
                        <p class="text-muted">Köyümüzün altyapı ve sosyal ihtiyaçlarını karşılamak için çeşitli projeler geliştiriyoruz.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-users"></i></div>
                        <h3>Etkinlikler</h3>
                        <p class="text-muted">Köy halkını bir araya getiren kültürel ve sosyal etkinlikler düzenliyoruz.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row g-4 text-center">
                <?php foreach ($stats as $stat): ?>
                <div class="col-6 col-md-3">
                    <div class="p-4 rounded-4 bg-light">
                        <div class="display-4 fw-bold text-primary mb-2 stat-value" data-count="<?php echo htmlspecialchars($stat['value']); ?>">0</div>
                        <div class="text-muted fw-bold"><?php echo htmlspecialchars($stat['label']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Projects Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Projelerimiz</h2>
            <div class="row g-4">
                <?php foreach ($projects as $index => $project):
                    // Resim yoksa gösterme
                    if (empty($project['image'])) continue;
                    
                    $projectImage = $project['image'];
                    if (!empty($basePath) && strpos($projectImage, '/') === 0) {
                        $projectImage = $basePath . $projectImage;
                    }
                ?>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="project-card">
                        <div class="project-image">
                            <img src="<?php echo htmlspecialchars($projectImage); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>" onerror="hideBrokenItem(this)">
                        </div>
                        <div class="project-body">
                            <h4 class="h5 fw-bold mb-2"><?php echo htmlspecialchars($project['title']); ?></h4>
                            <span class="badge bg-light text-primary mb-3"><?php echo htmlspecialchars($project['category']); ?></span>
                            <p class="text-muted text-sm"><?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...</p>
                            <a href="proje-detay.php?id=<?php echo $project['id']; ?>" class="btn btn-outline-primary btn-sm rounded-pill w-100">Detayları Gör</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-5" data-aos="fade-up">
                <a href="projeler.php" class="btn btn-modern btn-modern-primary">Tüm Projelerimiz</a>
            </div>
        </div>
    </section>

    <!-- News Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Son Haberler</h2>
            <div class="row g-4 justify-content-center">
                <?php
                // Use same filtering logic as old code
                $featuredNews = array_filter($news, function($item) {
                    return isset($item['featured']) && $item['featured'] == 1;
                });
                $regularNews = array_filter($news, function($item) {
                    return !isset($item['featured']) || $item['featured'] != 1;
                });
                $featuredCount = min(count($featuredNews), 2);
                $featuredSlice = array_slice($featuredNews, 0, $featuredCount);
                $regularCount = min(count($regularNews), 6 - $featuredCount);
                $regularSlice = array_slice($regularNews, 0, $regularCount);
                $displayNews = array_merge($featuredSlice, $regularSlice);
                
                // Ensure uniqueness by ID
                $uniqueNews = [];
                foreach ($displayNews as $item) {
                    if (!isset($uniqueNews[$item['id']])) {
                        $uniqueNews[$item['id']] = $item;
                    }
                }
                $displayNews = array_values($uniqueNews);

                foreach ($displayNews as $index => $newsItem):
                    // Resim veya açıklama yoksa gösterme
                    if (empty($newsItem['image']) || empty(trim(strip_tags($newsItem['description'])))) continue;

                    $isLarge = $index < $featuredCount;
                    $colClass = $isLarge ? 'col-md-6' : 'col-md-4';
                    
                    $newsImage = $newsItem['image'];
                    if (!empty($basePath) && strpos($newsImage, '/') === 0) {
                        $newsImage = $basePath . $newsImage;
                    }
                ?>
                <div class="<?php echo $colClass; ?>" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="news-card">
                        <div class="news-image" style="<?php echo $isLarge ? 'height: 300px;' : 'height: 200px;'; ?>">
                            <img src="<?php echo htmlspecialchars($newsImage); ?>" alt="<?php echo htmlspecialchars($newsItem['title']); ?>" onerror="hideBrokenItem(this)">
                            <div class="position-absolute top-0 start-0 m-3 badge bg-primary"><?php echo date('d M Y', strtotime($newsItem['date'])); ?></div>
                        </div>
                        <div class="news-content">
                            <h3 class="<?php echo $isLarge ? 'h4' : 'h5'; ?> fw-bold mb-3"><?php echo htmlspecialchars($newsItem['title']); ?></h3>
                            <p class="text-muted text-sm mb-4"><?php echo htmlspecialchars(substr($newsItem['description'], 0, $isLarge ? 150 : 100)); ?>...</p>
                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="https://www.hacikislakoyu.org/system/image/logo-png.png" alt="Author" width="24" height="24" class="rounded-circle">
                                    <span class="text-xs text-muted"><?php echo htmlspecialchars($newsItem['author'] ?? 'Yönetim'); ?></span>
                                </div>
                                <a href="haber-detay.php?id=<?php echo $newsItem['id']; ?>" class="text-primary fw-bold text-sm">Oku <i class="fas fa-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Events Section -->
    <?php if (!empty($events)): ?>
    <section class="py-5">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Yaklaşan Etkinlikler</h2>
            <div class="row g-4">
                <?php foreach ($events as $index => $event): ?>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="event-card">
                        <div class="event-header">
                            <div class="event-date">
                                <span class="event-day"><?php echo date('d', strtotime($event['date'])); ?></span>
                                <span class="event-month"><?php echo date('M', strtotime($event['date'])); ?></span>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <div class="text-sm text-muted"><i class="fas fa-map-marker-alt me-1 text-primary"></i> <?php echo htmlspecialchars($event['location']); ?></div>
                            </div>
                        </div>
                        <div class="event-content">
                            <p class="text-muted text-sm mb-3"><?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>...</p>
                            <div class="d-flex flex-column gap-2 text-sm text-secondary">
                                <div><i class="fas fa-clock me-2 text-primary"></i> <?php echo htmlspecialchars($event['time']); ?></div>
                                <div><i class="fas fa-users me-2 text-primary"></i> <?php echo htmlspecialchars($event['participants']); ?> Katılımcı</div>
                            </div>
                        </div>
                        <div class="event-footer">
                            <a href="etkinlik-detay.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-secondary rounded-pill">Detaylar</a>
                            <a href="etkinlik-katil.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary rounded-pill">Katıl</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Gallery Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Galeri</h2>
            <div class="row g-3" id="lightgallery">
                <?php foreach ($gallery as $index => $item):
                    // Resim yolu yoksa gösterme
                    if (empty($item['thumb']) || empty($item['full'])) continue;
                    
                    $thumb = $item['thumb'];
                    $full = $item['full'];
                    if (!empty($basePath) && strpos($thumb, '/') === 0) $thumb = $basePath . $thumb;
                    if (!empty($basePath) && strpos($full, '/') === 0) $full = $basePath . $full;
                ?>
                <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                    <div class="gallery-item" data-src="<?php echo htmlspecialchars($full); ?>" data-sub-html="<h4><?php echo htmlspecialchars($item['title']); ?></h4>">
                        <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" onerror="hideBrokenItem(this)">
                        <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex align-items-center justify-content-center opacity-0 hover:opacity-100 transition-all">
                            <i class="fas fa-search-plus text-white fs-2"></i>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-5" data-aos="fade-up">
                <a href="galeri.php" class="btn btn-modern btn-modern-primary">Tüm Galeri</a>
            </div>
        </div>
    </section>

    <!-- Info Modal -->
    <div class="modal fade" id="infoModal" tabindex="-1" aria-labelledby="infoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 p-4 position-relative" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);">
                    <!-- Dekoratif Arka Plan -->
                    <div class="position-absolute top-0 end-0 opacity-10 p-3">
                        <i class="fas fa-bullhorn fa-4x text-white"></i>
                    </div>
                    
                    <div class="d-flex align-items-center position-relative z-1">
                        <div class="icon-box bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                            <i class="fas fa-bell text-white fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-1" id="infoModalLabel">Önemli Duyurular</h5>
                            <p class="text-white-50 mb-0 small">Lütfen aşağıdaki bilgilendirmeleri dikkatlice okuyunuz.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 z-2" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                
                <div class="modal-body p-0 bg-light">
                    <div class="p-4">
                        <!-- Cenaze Bilgilendirmesi -->
                        <div class="card border-0 shadow-sm mb-4 rounded-4 overflow-hidden hover-shadow transition-all">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fas fa-heart-broken text-danger"></i>
                                    </div>
                                    <h6 class="fw-bold text-danger mb-0">Cenaze Taziye Bilgilendirmesi</h6>
                                </div>
                                
                                <div class="ps-5 ms-2 border-start border-3 border-danger border-opacity-25">
                                    <p class="mb-3 text-secondary" style="line-height: 1.7; font-size: 0.95rem;">
                                        Bir yakınını kaybetmenin üzüntüsü içindeki cenaze sahiplerinin, misafirlere yemek hazırlaması dinen <strong>mekruh</strong> görülmüştür <em>(İbn Âbidîn)</em>. Bunun yerine komşuların ikramda bulunması <strong>sünnettir</strong>.
                                    </p>
                                </div>
                                
                                <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-0 mt-3 d-flex align-items-center">
                                    <i class="fas fa-hands-helping fs-4 me-3"></i>
                                    <div class="fw-bold small">
                                        BİZLER DE BU SÜNNETİ YERİNE GETİRMEK İÇİN DERNEK OLARAK SİZLERLE BERABER BU GÖREVİ ÜSTLENMEK İSTİYORUZ. DESTEKLERİNİZİ BEKLİYORUZ.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Banka Bilgileri -->
                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden hover-shadow transition-all">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fas fa-university text-primary"></i>
                                    </div>
                                    <h6 class="fw-bold text-primary mb-0">Banka Hesap Bilgileri</h6>
                                </div>
                                
                                <div class="p-4 bg-body-tertiary rounded-3 border border-light-subtle position-relative">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <p class="text-muted text-uppercase text-xs fw-bold mb-1">Banka</p>
                                            <p class="fw-bold mb-0 text-dark">ZIRAAT BANKASI</p>
                                        </div>
                                        <i class="fas fa-credit-card text-muted opacity-25 fs-2"></i>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <p class="text-muted text-uppercase text-xs fw-bold mb-1">IBAN</p>
                                        <div class="d-flex align-items-center bg-white rounded border p-2">
                                            <span id="ibanText" class="font-monospace me-auto text-dark fw-bold text-break">TR75 0001 0000 2097 5576 6450 01</span>
                                            <button class="btn btn-sm btn-light border ms-2" onclick="copyIbanToClipboard()" title="Kopyala">
                                                <i class="fas fa-copy text-primary"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <p class="text-muted text-uppercase text-xs fw-bold mb-1">Alıcı Adı</p>
                                        <p class="mb-0 text-dark small fw-medium">HACIKIŞLA KÖYÜ SOSYAL YARDIMLAŞMA VE KALKINDIRMA DERNEĞİ</p>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mt-3 text-muted small">
                                    <i class="fas fa-shield-alt text-success me-2"></i>
                                    <span>Tüm bağışlar şeffaflık ilkesi gereği web sitemizde yayınlanmaktadır.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                    <button type="button" class="btn btn-dark rounded-pill px-5 py-2 fw-bold shadow-sm" data-bs-dismiss="modal">
                        <i class="fas fa-check me-2"></i> Okudum, Anladım
                    </button>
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
                        <li><i class="fas fa-map-marker-alt me-2 text-primary"></i> <?php echo htmlspecialchars($contact['address_short']); ?></li>
                        <li><i class="fas fa-phone me-2 text-primary"></i> <?php echo htmlspecialchars($contact['phone']); ?></li>
                        <li><i class="fas fa-envelope me-2 text-primary"></i> <?php echo htmlspecialchars($contact['email']); ?></li>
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
    <script src="https://cdn.jsdelivr.net/npm/swiper@10.2.0/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/lightgallery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/plugins/zoom/lg-zoom.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightgallery@2.7.1/plugins/thumbnail/lg-thumbnail.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({ duration: 800, once: true });
            
            // LightGallery
            lightGallery(document.getElementById('lightgallery'), {
                plugins: [lgZoom, lgThumbnail],
                speed: 500,
                selector: '.gallery-item'
            });

            // Show Info Modal on Load (if not shown in this session)
            const infoModal = new bootstrap.Modal(document.getElementById('infoModal'));
            if (!sessionStorage.getItem('infoModalShown')) {
                infoModal.show();
                sessionStorage.setItem('infoModalShown', 'true');
            }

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
            counterElements.forEach(counter => observer.observe(counter));
            
            // Branding
            console.log("%c Powered by Teymensel - teymensel.com ", "background: #034f84; color: #fff; padding: 5px; border-radius: 3px; font-weight: bold;");
        });

        // IBAN Kopyalama Fonksiyonu
        function copyIbanToClipboard() {
            const ibanText = document.getElementById('ibanText').innerText;
            navigator.clipboard.writeText(ibanText).then(function() {
                const btn = document.querySelector('button[onclick="copyIbanToClipboard()"]');
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check small"></i> Kopyalandı';
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-success');
                
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-primary');
                }, 2000);
            }, function(err) {
                console.error('Kopyalama hatası: ', err);
            });
        }
    </script>
</body>
</html>