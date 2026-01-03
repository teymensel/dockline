<?php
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
$whatsapp = $conn->query("SELECT * FROM whatsapp LIMIT 1")->fetch_assoc();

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

$whatsapp = fetchData($conn, "SELECT * FROM whatsapp LIMIT 1");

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
$galleryQuery = "SELECT * FROM gallery";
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
$gallery = fetchData($conn, $galleryQuery, true);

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

// Renk parlaklığını ayarlama fonksiyonu - düzeltilmiş versiyon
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

// Renk kontrastını kontrol et - düzeltilmiş versiyon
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

// Logo rengini analiz et ve tema renklerini belirle - only if logo exists
if (isset($site['logo']) && !empty($site['logo'])) {
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . htmlspecialchars($site['logo']);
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

// Header dosyasını dahil et
include 'includes/header.php';
?>

<!-- Hero Section - İyileştirilmiş Tasarım -->
<section class="about-hero position-relative overflow-hidden">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center" data-aos="fade-up">
                <h1 class="about-hero-title display-4 fw-bold mb-4">Hakkımızda</h1>
                <p class="about-hero-subtitle lead mx-auto mb-4" style="max-width: 700px;">Hacıkışla Köyü Derneği olarak köyümüzün gelişimi ve hemşehrilerimizin dayanışması için çalışıyoruz.</p>
                <nav aria-label="breadcrumb" data-aos="fade-up" data-aos-delay="100">
                    <ol class="breadcrumb justify-content-center bg-transparent mb-0">
                        <li class="breadcrumb-item"><a href="index.php" class="text-white text-decoration-none">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active text-white" aria-current="page">Hakkımızda</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    
    <!-- Dekoratif Arka Plan Elementleri -->
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.9) 0%, rgba(var(--primary-dark-rgb), 0.95) 100%);"></div>
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('https://img.freepik.com/free-photo/aerial-view-beautiful-village_23-2149490921.jpg?w=1380&t=st=1684298672~exp=1684299272~hmac=example'); background-size: cover; background-position: center; opacity: 0.15; mix-blend-mode: overlay;"></div>
    
    <!-- Dalga Şekli -->
    <div class="position-absolute bottom-0 start-0 w-100 overflow-hidden" style="height: 40px; transform: translateY(1px);">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
            <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,149.3C960,160,1056,160,1152,138.7C1248,117,1344,75,1392,53.3L1440,32L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
    </div>
</section>

<!-- Misyon, Vizyon, Değerler - İyileştirilmiş Tasarım -->
<section class="about-section py-5">
    <div class="container py-4">
        <div class="row mb-5">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title position-relative mb-4 pb-3" data-aos="fade-up">Biz Kimiz?</h2>
                <p class="lead text-muted" data-aos="fade-up" data-aos-delay="100">
                    Hacıkışla Köyü Derneği, köyümüzün gelişimi ve hemşehrilerimizin dayanışması için çalışan bir sivil toplum kuruluşudur.
                    Köyümüzün kültürel mirasını korumak, sosyal dayanışmayı güçlendirmek ve köyümüzün kalkınmasına katkıda bulunmak amacıyla 2014 yılında kurulmuştur.
                </p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="about-card text-center h-100 position-relative">
                    <!-- Dekoratif Arka Plan Deseni -->
                    <div class="position-absolute top-0 end-0 p-3 opacity-10">
                        <i class="fas fa-bullseye fa-3x text-primary"></i>
                    </div>
                    
                    <div class="about-card-icon mx-auto mb-4">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3 class="about-card-title mb-3">Misyonumuz</h3>
                    <p class="about-card-text mb-0">
                        Hacıkışla Köyü'nün kültürel değerlerini korumak, köy halkının sosyal ve ekonomik refahını artırmak,
                        hemşehrilerimiz arasında dayanışmayı güçlendirmek ve köyümüzün gelecek nesillere daha yaşanabilir bir yer olarak aktarılmasını sağlamak.
                    </p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="about-card text-center h-100 position-relative">
                    <!-- Dekoratif Arka Plan Deseni -->
                    <div class="position-absolute top-0 end-0 p-3 opacity-10">
                        <i class="fas fa-eye fa-3x text-primary"></i>
                    </div>
                    
                    <div class="about-card-icon mx-auto mb-4">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3 class="about-card-title mb-3">Vizyonumuz</h3>
                    <p class="about-card-text mb-0">
                        Hacıkışla Köyü'nü kültürel mirasını koruyan, ekonomik olarak kalkınmış, sosyal dayanışmanın güçlü olduğu,
                        eğitim ve sağlık hizmetlerinin en iyi şekilde sunulduğu örnek bir köy haline getirmek.
                    </p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="about-card text-center h-100 position-relative">
                    <!-- Dekoratif Arka Plan Deseni -->
                    <div class="position-absolute top-0 end-0 p-3 opacity-10">
                        <i class="fas fa-handshake fa-3x text-primary"></i>
                    </div>
                    
                    <div class="about-card-icon mx-auto mb-4">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3 class="about-card-title mb-3">Değerlerimiz</h3>
                    <p class="about-card-text mb-0">
                        Dayanışma, şeffaflık, hesap verebilirlik, katılımcılık, adalet, eşitlik ve sürdürülebilirlik
                        ilkelerine bağlı kalarak çalışmalarımızı yürütüyoruz.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tarihçe ve Kuruluş - İyileştirilmiş Tasarım -->
<section class="about-section py-5 bg-light">
    <div class="container py-4">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0" data-aos="fade-right">
                <div class="about-image position-relative rounded-4 overflow-hidden shadow-lg">
                    <img src="https://t4.ftcdn.net/jpg/00/86/42/77/360_F_86427750_nhEaytItSBlW1hVQNRBx9fSGgxxamJ4Q.jpg" alt="Hacıkışla Köyü Derneği Tarihçe" class="w-100 h-100 object-fit-cover">
                    
                    <!-- Görsel Üzerinde Overlay ve Etiket -->
                    <div class="position-absolute top-0 start-0 w-100 h-100 bg-gradient-dark opacity-20"></div>
                    <div class="position-absolute top-0 start-0 m-4">
                        <span class="badge bg-primary px-3 py-2 rounded-pill fs-6">Est. 2014</span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6" data-aos="fade-left">
                <div class="about-content ps-lg-4">
                    <h2 class="about-section-title mb-4 pb-2">Tarihçemiz</h2>
                    <p class="mb-4">
                        Hacıkışla Köyü Sosyal Yardımlaşma ve Kalkındırma Derneği, 31 Ekim 2014 tarihinde Sakarya ili Hendek İlçesi
                        Hacıkışla Köyü muhtarlık binasında resmi olarak kurulmuştur.
                    </p>
                    <p class="mb-4">
                        Derneğimiz, köyümüzün gelişimi ve hemşehrilerimizin dayanışması için çalışmak, kültürel değerlerimizi korumak ve
                        gelecek nesillere aktarmak amacıyla kurulmuştur.
                    </p>
                    <p class="mb-4">
                        Kuruluşundan bu yana derneğimiz, köyümüzün altyapı sorunlarının çözümü, eğitim ve sağlık hizmetlerinin iyileştirilmesi,
                        sosyal ve kültürel etkinliklerin düzenlenmesi gibi birçok alanda çalışmalar yürütmüştür.
                    </p>
                    
                    <!-- Tarihçe Zaman Çizelgesi -->
                    <div class="d-flex align-items-center mb-4">
                        <div class="timeline-dot bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0;">
                            <i class="fas fa-calendar-alt text-white"></i>
                        </div>
                        <div class="ms-3">
                            <h6 class="mb-1">31 Ekim 2014</h6>
                            <p class="text-muted mb-0">Derneğimizin resmi kuruluş tarihi</p>
                        </div>
                    </div>
                    
                    <a href="tarihce.php" class="btn btn-primary btn-lg rounded-pill px-4">
                        <i class="fas fa-history me-2"></i> Detaylı Tarihçe
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Çalışma Alanlarımız - İyileştirilmiş Tasarım -->
<section class="about-section py-5">
    <div class="container py-4">
        <div class="row mb-5">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title position-relative mb-4 pb-3" data-aos="fade-up">Çalışma Alanlarımız</h2>
                <p class="lead text-muted" data-aos="fade-up" data-aos-delay="100">
                    Derneğimiz, köyümüzün gelişimi ve hemşehrilerimizin refahı için çeşitli alanlarda çalışmalar yürütmektedir.
                </p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <h3 class="value-title mb-3">Sosyal Yardımlaşma</h3>
                    <p class="value-text mb-0">
                        İhtiyaç sahibi hemşehrilerimize maddi ve manevi destek sağlıyor, dayanışma kültürünü güçlendiriyoruz.
                    </p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3 class="value-title mb-3">Eğitim Desteği</h3>
                    <p class="value-text mb-0">
                        Köyümüzden eğitim gören öğrencilere burs ve eğitim materyali desteği sağlıyor, eğitim seviyesini yükseltmeyi hedefliyoruz.
                    </p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-landmark"></i>
                    </div>
                    <h3 class="value-title mb-3">Kültürel Miras</h3>
                    <p class="value-text mb-0">
                        Köyümüzün kültürel değerlerini ve geleneklerini korumak, yaşatmak ve gelecek nesillere aktarmak için çalışıyoruz.
                    </p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-road"></i>
                    </div>
                    <h3 class="value-title mb-3">Altyapı Geliştirme</h3>
                    <p class="value-text mb-0">
                        Köyümüzün altyapı sorunlarının çözümü için yerel yönetimlerle işbirliği yapıyor, yaşam kalitesini artırıyoruz.
                    </p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h3 class="value-title mb-3">Sağlık Hizmetleri</h3>
                    <p class="value-text mb-0">
                        Köyümüzde sağlık hizmetlerinin iyileştirilmesi için çalışıyor, sağlık taramaları ve bilinçlendirme faaliyetleri düzenliyoruz.
                    </p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="600">
                <div class="value-card h-100 border-start border-4 border-primary">
                    <div class="value-icon mb-3 text-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="value-title mb-3">Sosyal Etkinlikler</h3>
                    <p class="value-text mb-0">
                        Hemşehrilerimizi bir araya getiren sosyal ve kültürel etkinlikler düzenleyerek birlik ve beraberliği güçlendiriyoruz.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- İstatistikler - İyileştirilmiş Tasarım -->
<section class="stats-section py-5 position-relative">
    <div class="container py-4 stats-container">
        <div class="row mb-5">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title text-white position-relative mb-4 pb-3" data-aos="fade-up">Rakamlarla Derneğimiz</h2>
                <p class="lead text-white-50" data-aos="fade-up" data-aos-delay="100">
                    Kuruluşumuzdan bu yana gerçekleştirdiğimiz çalışmaların bazı istatistikleri
                </p>
            </div>
        </div>
        
        <div class="row g-4">
            <?php foreach ($stats as $index => $stat): ?>
            <div class="col-6 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                <div class="stat-item text-center rounded-4 h-100">
                    <div class="stat-icon mb-3">
                        <i class="<?php echo htmlspecialchars($site['logo']); ?>"></i>
                    </div>
                    <div class="stat-number display-4 fw-bold mb-2" data-count="<?php echo htmlspecialchars($stat['value']); ?>">0</div>
                    <div class="stat-label fs-5"><?php echo htmlspecialchars($stat['label']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Paralaks Arka Plan Efekti -->
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.95) 0%, rgba(var(--primary-dark-rgb), 0.98) 100%);"></div>
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('https://img.freepik.com/free-photo/aerial-view-beautiful-village_23-2149490921.jpg?w=1380&t=st=1684298672~exp=1684299272~hmac=example'); background-size: cover; background-position: center; background-attachment: fixed; opacity: 0.1; mix-blend-mode: overlay;"></div>
</section>

<!-- Yönetim Kurulumuz - İyileştirilmiş Tasarım -->
<section class="team-section py-5 bg-light">
    <div class="container py-4">
        <div class="row mb-5">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title position-relative mb-4 pb-3" data-aos="fade-up">Yönetim Kurulumuz</h2>
                <p class="lead text-muted" data-aos="fade-up" data-aos-delay="100">
                    Derneğimizin faaliyetlerini yürüten değerli yönetim kurulu üyelerimiz
                </p>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Başkan -->
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="team-card h-100 rounded-4 overflow-hidden shadow-sm">
                    <div class="team-image position-relative">
                        <img src="<?php echo htmlspecialchars($president['image']); ?>" alt="<?php echo htmlspecialchars($president['name']); ?>" class="w-100 h-100 object-fit-cover">
                        
                        <!-- Başkan Etiketi -->
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge bg-primary px-3 py-2 rounded-pill">Başkan</span>
                        </div>
                    </div>
                    <div class="team-content p-4 text-center">
                        <h3 class="team-name mb-2"><?php echo htmlspecialchars($president['name']); ?></h3>
                        <p class="team-position text-muted mb-3">Dernek Başkanı</p>
                        <div class="team-social d-flex justify-content-center gap-2">
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Diğer Yönetim Kurulu Üyeleri (Örnek) -->
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                <div class="team-card h-100 rounded-4 overflow-hidden shadow-sm">
                    <div class="team-image">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Yönetim Kurulu Üyesi" class="w-100 h-100 object-fit-cover">
                    </div>
                    <div class="team-content p-4 text-center">
                        <h3 class="team-name mb-2">Ahmet Yılmaz</h3>
                        <p class="team-position text-muted mb-3">Başkan Yardımcısı</p>
                        <div class="team-social d-flex justify-content-center gap-2">
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                <div class="team-card h-100 rounded-4 overflow-hidden shadow-sm">
                    <div class="team-image">
                        <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="Yönetim Kurulu Üyesi" class="w-100 h-100 object-fit-cover">
                    </div>
                    <div class="team-content p-4 text-center">
                        <h3 class="team-name mb-2">Ayşe Kaya</h3>
                        <p class="team-position text-muted mb-3">Genel Sekreter</p>
                        <div class="team-social d-flex justify-content-center gap-2">
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-5">
            <a href="yonetim.php" class="btn btn-primary btn-lg rounded-pill px-4">
                <i class="fas fa-users me-2"></i> Tüm Yönetim Kurulu
            </a>
        </div>
    </div>
</section>

<!-- Çağrı (CTA) Bölümü - İyileştirilmiş Tasarım -->
<section class="cta-section py-5">
    <div class="container py-4">
        <div class="cta-card rounded-4 shadow-lg p-5 position-relative overflow-hidden" data-aos="fade-up">
            <!-- Dekoratif Arka Plan Deseni -->
            <div class="position-absolute top-0 end-0 p-4 opacity-10">
                <i class="fas fa-hands-helping fa-5x text-primary"></i>
            </div>
            
            <div class="row align-items-center">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <h2 class="cta-title display-5 fw-bold mb-3">Derneğimize Katılın</h2>
                    <p class="cta-text lead mb-0">
                        Siz de Hacıkışla Köyü Derneği'ne üye olarak köyümüzün gelişimine katkıda bulunabilir,
                        etkinliklerimize katılabilir ve dayanışma ağımızın bir parçası olabilirsiniz.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="cta-buttons d-flex flex-column flex-sm-row gap-3 justify-content-lg-end">
                        <a href="uyeol.php" class="btn btn-primary btn-lg rounded-pill px-4">
                            <i class="fas fa-user-plus me-2"></i> Üye Ol
                        </a>
                        <a href="bagis.php" class="btn btn-outline-primary btn-lg rounded-pill px-4">
                            <i class="fas fa-hand-holding-heart me-2"></i> Bağış Yap
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
// Footer dosyasını dahil et
include 'includes/footer.php';
?>

<!-- Ek Özel Stil -->
<style>
    /* Opacity Yardımcı Sınıfı */
    .opacity-10 {
        opacity: 0.1;
    }
    
    /* Gradient Arka Plan */
    .bg-gradient-dark {
        background: linear-gradient(to bottom, rgba(0,0,0,0), rgba(0,0,0,0.7));
    }
    
    /* Özel Animasyonlar */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    
    /* Kart Hover Efektleri */
    .about-card {
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .about-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(var(--primary-rgb), 0.1) !important;
    }
    
    .value-card {
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .value-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 10px 25px rgba(var(--primary-rgb), 0.1) !important;
    }
    
    .team-card {
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .team-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(var(--primary-rgb), 0.1) !important;
    }
    
    .team-card .team-image img {
        transition: all 0.5s ease;
    }
    
    .team-card:hover .team-image img {
        transform: scale(1.05);
    }
    
    .team-social a {
        background-color: rgba(var(--primary-rgb), 0.1);
        color: var(--primary);
        transition: all 0.3s ease;
    }
    
    .team-social a:hover {
        background-color: var(--primary);
        color: var(--primary-text);
        transform: translateY(-3px);
    }
    
    /* Stat Kartları İyileştirmeleri */
    .stat-item {
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
        backdrop-filter: blur(5px);
    }
    
    .stat-item:hover {
        transform: translateY(-10px) scale(1.03);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2) !important;
    }
    
    .stat-number {
        background: linear-gradient(135deg, #ffffff, #f0f0f0);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 2px 10px rgba(255, 255, 255, 0.1);
    }
    
    /* Tarihçe Zaman Çizelgesi */
    .timeline-dot {
        box-shadow: 0 0 0 5px rgba(var(--primary-rgb), 0.2);
    }
    
    /* Dalga Animasyonu */
    @keyframes wave {
        0% { transform: translateX(0) translateZ(0) scaleY(1); }
        50% { transform: translateX(-25%) translateZ(0) scaleY(0.8); }
        100% { transform: translateX(-50%) translateZ(0) scaleY(1); }
    }
    
    /* Responsive İyileştirmeler */
    @media (max-width: 991.98px) {
        .cta-card {
            padding: 3rem 2rem !important;
        }
        
        .cta-buttons {
            justify-content: center !important;
            margin-top: 1.5rem;
        }
    }
    
    @media (max-width: 767.98px) {
        .about-hero {
            padding: 4rem 0 !important;
        }
        
        .about-hero-title {
            font-size: 2.5rem !important;
        }
        
        .section-title {
            font-size: 2rem !important;
        }
        
        .stat-number {
            font-size: 2.5rem !important;
        }
    }
    
    @media (max-width: 575.98px) {
        .about-hero {
            padding: 3rem 0 !important;
        }
        
        .about-hero-title {
            font-size: 2rem !important;
        }
        
        .section-title {
            font-size: 1.75rem !important;
        }
        
        .cta-card {
            padding: 2rem 1.5rem !important;
        }
        
        .cta-title {
            font-size: 1.75rem !important;
        }
        
        .cta-buttons {
            flex-direction: column !important;
        }
        
        .cta-buttons .btn {
            width: 100%;
        }
    }
</style>

<!-- Özel JavaScript -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Sayfa yüklendiğinde AOS animasyonlarını başlat
        AOS.init({
            duration: 800,
            easing: 'ease-out-cubic',
            once: true,
            mirror: false,
            disable: window.innerWidth < 768
        });
        
        // Sayaç Animasyonu - İyileştirilmiş Versiyon
        const counterElements = document.querySelectorAll('.stat-number');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const target = entry.target;
                    const countTo = parseInt(target.getAttribute('data-count'));
                    
                    // Sayaç hızını değere göre ayarla
                    const duration = 2000; // 2 saniye
                    const steps = 50; // Toplam adım sayısı
                    const stepTime = duration / steps;
                    const increment = countTo / steps;
                    
                    let current = 0;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= countTo) {
                            target.textContent = countTo.toLocaleString('tr-TR');
                            clearInterval(timer);
                        } else {
                            target.textContent = Math.floor(current).toLocaleString('tr-TR');
                        }
                    }, stepTime);
                    
                    observer.unobserve(target);
                }
            });
        }, { threshold: 0.2 });
        
        counterElements.forEach(counter => {
            observer.observe(counter);
        });
        
        // Paralaks Efekti
        window.addEventListener('scroll', function() {
            const parallaxElements = document.querySelectorAll('.stats-section .position-absolute');
            const scrollPosition = window.pageYOffset;
            
            parallaxElements.forEach(element => {
                const speed = 0.5;
                const yPos = -(scrollPosition * speed);
                element.style.transform = `translateY(${yPos}px)`;
            });
        });
    });
</script>