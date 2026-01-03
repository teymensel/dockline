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

// ID Kontrolü
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: haberler.php");
    exit;
}

// Haberi çek
$newsQuery = "SELECT n.*, c.category_name, 'Admin' as author_name 
              FROM news n 
              LEFT JOIN news_categories c ON n.category_id = c.id 
              WHERE n.id = $id AND n.active = 1";
$newsItem = fetchData($conn, $newsQuery);

if (!$newsItem) {
    // Haber bulunamadı veya aktif değil
    header("Location: haberler.php"); // Veya 404 sayfası
    exit;
}

// Okunma sayısını artır
$conn->query("UPDATE news SET view_count = view_count + 1 WHERE id = $id");

// Veritabanından diğer verileri çek
$site = fetchData($conn, "SELECT * FROM site LIMIT 1");
$contact = fetchData($conn, "SELECT * FROM contact LIMIT 1");
$social_media = fetchData($conn, "SELECT * FROM social_media", true);
$president = fetchData($conn, "SELECT * FROM president LIMIT 1");
$whatsapp = fetchData($conn, "SELECT * FROM whatsapp LIMIT 1");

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

// Sayfa bilgileri
$pageTitle = htmlspecialchars($newsItem['title']) . ' - ' . (isset($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği');
$pageDescription = htmlspecialchars(substr(strip_tags($newsItem['content']), 0, 160));
$pageAuthor = isset($newsItem['author_name']) ? htmlspecialchars($newsItem['author_name']) : 'Dernek Yönetimi';
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? htmlspecialchars($site['favicon']) : '/system/image/logo-png.png';
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? htmlspecialchars($site['logo']) : '/system/image/logo-png.png';

// Base Path ayarı
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

// Logo ve Favicon yolunu düzelt
if (!empty($basePath) && strpos($pageLogo, '/') === 0 && strpos($pageLogo, $basePath) !== 0) {
    $pageLogo = $basePath . $pageLogo;
}
if (!empty($basePath) && strpos($pageFavicon, '/') === 0 && strpos($pageFavicon, $basePath) !== 0) {
    $pageFavicon = $basePath . $pageFavicon;
}

// Diğer Haberler (Sidebar için)
$other_news_query = "SELECT DISTINCT * FROM news WHERE active = 1 AND id != $id ORDER BY date DESC LIMIT 5";
$other_news = fetchData($conn, $other_news_query, true);

// Kategoriler (Sidebar için)
$categories = fetchData($conn, "SELECT DISTINCT * FROM news_categories ORDER BY display_order", true);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="<?php echo $pageDescription; ?>">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath . htmlspecialchars($newsItem['image']); ?>">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?>">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath . htmlspecialchars($newsItem['image']); ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $basePath; ?>/assets/images/apple-touch-icon.png">
    
    <!-- JSON-LD Schema -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "NewsArticle",
      "headline": "<?php echo htmlspecialchars($newsItem['title']); ?>",
      "image": [
        "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath . htmlspecialchars($newsItem['image']); ?>"
      ],
      "datePublished": "<?php echo date('c', strtotime($newsItem['date'])); ?>",
      "dateModified": "<?php echo date('c', strtotime($newsItem['date'])); ?>",
      "author": [{
          "@type": "Person",
          "name": "<?php echo htmlspecialchars($newsItem['author_name'] ?? 'Admin'); ?>"
      }]
    }
    </script>
    
    <!-- Fonts & CSS -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?php echo $theme['primary']; ?>;
            --primary-rgb: <?php echo $primaryRgb; ?>;
            --font-heading: 'Outfit', sans-serif;
            --font-body: 'Plus Jakarta Sans', sans-serif;
        }
        
        body { font-family: var(--font-body); background-color: #f8fafc; color: #0f172a; line-height: 1.6; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--font-heading); font-weight: 700; color: #0f172a; }
        a { text-decoration: none; transition: all 0.3s ease; }
        
        /* Navbar */
        .navbar { background: rgba(255, 255, 255, 0.95); box-shadow: 0 1px 2px rgba(0,0,0,0.05); padding: 1rem 0; }
        .nav-link { font-weight: 600; color: #475569; }
        .nav-link:hover, .nav-link.active { color: var(--primary); }
        
        /* Page Header */
        .page-header { background: linear-gradient(135deg, var(--primary), #023a61); color: white; padding: 6rem 0 4rem; position: relative; margin-bottom: 3rem; }
        
        /* Content */
        .news-detail-img { width: 100%; border-radius: 1rem; margin-bottom: 2rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .news-meta { color: #64748b; font-size: 0.9rem; margin-bottom: 1.5rem; display: flex; gap: 1.5rem; }
        .news-content { font-size: 1.1rem; color: #334155; line-height: 1.8; }
        .news-content p { margin-bottom: 1.5rem; }
        .news-content img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 1rem 0; }
        
        /* Sidebar */
        .sidebar-widget { background: white; padding: 1.5rem; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 2rem; }
        .widget-title { font-size: 1.25rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.1); padding-bottom: 0.75rem; margin-bottom: 1.25rem; color: var(--primary); }
        .recent-news-item { display: flex; gap: 1rem; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9; }
        .recent-news-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .recent-news-img { width: 80px; height: 60px; border-radius: 0.5rem; object-fit: cover; flex-shrink: 0; }
        .recent-news-content h6 { font-size: 0.95rem; margin-bottom: 0.25rem; line-height: 1.4; }
        .recent-news-content h6 a { color: #0f172a; }
        .recent-news-content h6 a:hover { color: var(--primary); }
        .recent-news-date { font-size: 0.8rem; color: #94a3b8; }
        
        /* Footer */
        .footer { background: #0f172a; color: white; padding: 5rem 0 2rem; margin-top: 4rem; }
        .footer h4, .footer h5 { color: white !important; }
        .footer a { color: rgba(255,255,255,0.7); }
        .footer a:hover { color: white; padding-left: 5px; }
        
        /* Back to top */
        .back-to-top { position: fixed; bottom: 20px; right: 20px; width: 45px; height: 45px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; opacity: 0; transition: all 0.3s; z-index: 999; cursor: pointer; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .back-to-top.active { opacity: 1; bottom: 30px; }
        .back-to-top:hover { transform: translateY(-3px); }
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

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <img src="<?php echo $pageLogo; ?>" alt="Logo" height="40">
                <span><?php echo isset($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği'; ?></span>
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
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == $nav_item['url']) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($nav_item['url']); ?>">
                                    <?php echo htmlspecialchars($nav_item['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3">
                        <a href="bagis.php" class="btn btn-primary rounded-pill px-4 py-2 text-sm text-white fw-bold"><i class="fas fa-heart me-2"></i>Bağış Yap</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <span class="badge bg-white bg-opacity-25 text-white mb-3 px-3 py-2 rounded-pill"><?php echo htmlspecialchars($newsItem['category_name'] ?? ''); ?></span>
                    <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($newsItem['title']); ?></h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb justify-content-center bg-transparent mb-0">
                            <li class="breadcrumb-item"><a href="index.php" class="text-white text-decoration-none">Ana Sayfa</a></li>
                            <li class="breadcrumb-item"><a href="haberler.php" class="text-white text-decoration-none">Haberler</a></li>
                            <li class="breadcrumb-item active text-white-50" aria-current="page">Detay</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="container pb-5">
        <div class="row g-5">
            <div class="col-lg-8">
                <article class="bg-white rounded-4 shadow-sm p-4 p-md-5">
                    <?php if (!empty($newsItem['image'])):
                        $detailImage = $newsItem['image'];
                        if (!empty($basePath) && strpos($detailImage, '/') === 0) $detailImage = $basePath . $detailImage;
                    ?>
                        <img src="<?php echo htmlspecialchars($detailImage); ?>" alt="<?php echo htmlspecialchars($newsItem['title']); ?>" class="news-detail-img" onerror="hideBrokenDetailImage(this)">
                    <?php endif; ?>
                    
                    <div class="news-meta border-bottom pb-3 mb-4">
                        <span title="Yayınlanma Tarihi"><i class="far fa-calendar-alt me-2 text-primary"></i> <?php echo date('d.m.Y', strtotime($newsItem['date'])); ?></span>
                        <span title="Yazar"><i class="far fa-user me-2 text-primary"></i> <?php echo htmlspecialchars($newsItem['author_name']); ?></span>
                        <span title="Okunma Sayısı"><i class="far fa-eye me-2 text-primary"></i> <?php echo number_format($newsItem['view_count']); ?></span>
                    </div>
                    
                    <div class="news-content">
                        <?php echo $newsItem['content']; ?>
                    </div>
                    
                    <div class="mt-5 pt-4 border-top">
                        <h5 class="fw-bold mb-3">Paylaş:</h5>
                        <div class="d-flex gap-2">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="btn btn-outline-primary rounded-circle" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="fab fa-facebook-f"></i></a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>&text=<?php echo urlencode($newsItem['title']); ?>" target="_blank" class="btn btn-outline-info rounded-circle" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="fab fa-twitter"></i></a>
                            <a href="https://wa.me/?text=<?php echo urlencode($newsItem['title'] . " " . "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="btn btn-outline-success rounded-circle" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    </div>
                </article>
            </div>
            
            <div class="col-lg-4">
                <!-- Search -->
                <div class="sidebar-widget">
                    <h4 class="widget-title">Haber Ara</h4>
                    <form action="haberler.php" method="get" class="d-flex">
                        <input type="text" name="ara" class="form-control me-2" placeholder="Ara...">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                
                <!-- Categories -->
                <div class="sidebar-widget">
                    <h4 class="widget-title">Kategoriler</h4>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="haberler.php" class="text-decoration-none text-secondary d-flex justify-content-between"><span>Tüm Haberler</span> <i class="fas fa-chevron-right small mt-1"></i></a></li>
                        <?php foreach ($categories as $cat):
                            // Kategori sayısını kontrol et
                            $cat_id = $cat['id'];
                            $count_query = "SELECT COUNT(DISTINCT id) as count FROM news WHERE active = 1 AND category_id = $cat_id";
                            $count_result = $conn->query($count_query);
                            $count = $count_result ? $count_result->fetch_assoc()['count'] : 0;
                            
                            if ($count > 0):
                        ?>
                            <li class="mb-2"><a href="haberler.php?kategori=<?php echo $cat['id']; ?>" class="text-decoration-none text-secondary d-flex justify-content-between"><span><?php echo htmlspecialchars($cat['category_name']); ?></span> <span class="badge bg-light text-dark rounded-pill"><?php echo $count; ?></span></a></li>
                        <?php endif; endforeach; ?>
                    </ul>
                </div>
                
                <!-- Recent News -->
                <div class="sidebar-widget">
                    <h4 class="widget-title">Son Haberler</h4>
                    <?php if ($other_news): foreach ($other_news as $item):
                        if (empty($item['image'])) continue;
                        
                        $recentImage = $item['image'];
                        if (!empty($basePath) && strpos($recentImage, '/') === 0) $recentImage = $basePath . $recentImage;
                    ?>
                        <div class="recent-news-item">
                            <img src="<?php echo htmlspecialchars($recentImage); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="recent-news-img" onerror="hideBrokenRecentNews(this)">
                            <div class="recent-news-content">
                                <h6><a href="haber-detay.php?id=<?php echo $item['id']; ?>" class="text-decoration-none fw-bold"><?php echo htmlspecialchars($item['title']); ?></a></h6>
                                <span class="recent-news-date"><i class="far fa-clock me-1"></i> <?php echo date('d.m.Y', strtotime($item['date'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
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
        function hideBrokenDetailImage(img) {
            img.style.display = 'none';
        }

        function hideBrokenRecentNews(img) {
            const item = img.closest('.recent-news-item');
            if (item) item.style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({ duration: 800, once: true });
            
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
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
        });
    </script>
</body>
</html>