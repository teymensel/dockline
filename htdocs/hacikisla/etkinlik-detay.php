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
    header("Location: etkinlikler.php");
    exit;
}

// Etkinliği çek
$eventQuery = "SELECT * FROM events WHERE id = $id AND active = 1";
$event = fetchData($conn, $eventQuery);

if (!$event) {
    header("Location: etkinlikler.php");
    exit;
}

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
$pageTitle = htmlspecialchars($event['title']) . ' - ' . (isset($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği');
$pageDescription = htmlspecialchars(substr(strip_tags($event['description']), 0, 160));
$pageAuthor = isset($site['author']) ? htmlspecialchars($site['author']) : 'Dernek Yönetimi';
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

// Diğer Etkinlikler (Alt kısım için)
$other_events_query = "SELECT * FROM events WHERE active = 1 AND id != $id ORDER BY date ASC LIMIT 3";
$other_events = fetchData($conn, $other_events_query, true);

// Tarih İşlemleri
$event_date = new DateTime($event['date']);
$current_date = new DateTime();
$is_upcoming = $event_date >= $current_date;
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
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath . '/assets/images/og-image.jpg'; ?>">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo $pageTitle; ?>">
    <meta property="twitter:description" content="<?php echo $pageDescription; ?>">
    <meta property="twitter:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath . '/assets/images/twitter-image.jpg'; ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $basePath; ?>/assets/images/apple-touch-icon.png">
    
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
        
        /* Event Details */
        .event-detail-card { background: white; border-radius: 1.5rem; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .event-header-img { height: 400px; width: 100%; object-fit: cover; position: relative; }
        .event-overlay { position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); padding: 3rem; color: white; }
        .event-date-box { background: white; color: var(--primary); padding: 1rem; border-radius: 1rem; text-align: center; display: inline-block; min-width: 80px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 1rem; }
        .event-day { font-size: 2rem; font-weight: 800; line-height: 1; display: block; }
        .event-month { font-size: 0.9rem; text-transform: uppercase; font-weight: 700; display: block; }
        
        .event-body { padding: 3rem; }
        .event-info-sidebar { background: #f8fafc; border-radius: 1rem; padding: 2rem; border: 1px solid #e2e8f0; }
        .event-info-item { display: flex; align-items: start; margin-bottom: 1.5rem; }
        .event-info-item:last-child { margin-bottom: 0; }
        .event-info-icon { width: 40px; height: 40px; background: rgba(var(--primary-rgb), 0.1); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem; flex-shrink: 0; }
        
        /* Other Events */
        .other-event-card { background: white; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: transform 0.3s; height: 100%; }
        .other-event-card:hover { transform: translateY(-5px); }
        .other-event-img { height: 180px; width: 100%; object-fit: cover; }
        .other-event-body { padding: 1.5rem; }
        
        /* Footer */
        .footer { background: #0f172a; color: white; padding: 5rem 0 2rem; margin-top: 4rem; }
        .footer a { color: rgba(255,255,255,0.7); }
        .footer a:hover { color: white; padding-left: 5px; }
        
        /* Back to top */
        .back-to-top { position: fixed; bottom: 20px; right: 20px; width: 45px; height: 45px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; opacity: 0; transition: all 0.3s; z-index: 999; cursor: pointer; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .back-to-top.active { opacity: 1; bottom: 30px; }
        .back-to-top:hover { transform: translateY(-3px); }
    </style>
</head>
<body>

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
                    <span class="badge bg-white bg-opacity-25 text-white mb-3 px-3 py-2 rounded-pill"><?php echo $is_upcoming ? 'Yaklaşan Etkinlik' : 'Geçmiş Etkinlik'; ?></span>
                    <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($event['title']); ?></h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb justify-content-center bg-transparent mb-0">
                            <li class="breadcrumb-item"><a href="index.php" class="text-white text-decoration-none">Ana Sayfa</a></li>
                            <li class="breadcrumb-item"><a href="etkinlikler.php" class="text-white text-decoration-none">Etkinlikler</a></li>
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
            <!-- Sol Kolon: Etkinlik Detayı -->
            <div class="col-lg-8">
                <div class="event-detail-card mb-5">
                    <div class="position-relative">
                        <img src="https://tiki52tequesta.com/wp-content/uploads/2024/11/tribe-event-placeholder-image.svg" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-header-img">
                        <div class="event-overlay">
                            <div class="event-date-box">
                                <span class="event-day"><?php echo $event_date->format('d'); ?></span>
                                <span class="event-month"><?php echo $event_date->format('M'); ?></span>
                            </div>
                            <h2 class="text-white fw-bold mb-0"><?php echo htmlspecialchars($event['title']); ?></h2>
                        </div>
                    </div>
                    
                    <div class="event-body">
                        <h4 class="fw-bold mb-4 text-primary">Etkinlik Hakkında</h4>
                        <div class="event-description text-secondary" style="font-size: 1.1rem; line-height: 1.8;">
                            <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                        </div>
                        
                        <?php if (!empty($event['map_embed'])): ?>
                        <div class="mt-5">
                            <h5 class="fw-bold mb-3">Konum Haritası</h5>
                            <div class="ratio ratio-16x9 rounded-4 overflow-hidden shadow-sm">
                                <?php echo $event['map_embed']; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sağ Kolon: Bilgiler -->
            <div class="col-lg-4">
                <div class="event-info-sidebar sticky-top" style="top: 100px;">
                    <h4 class="fw-bold mb-4 pb-3 border-bottom">Etkinlik Detayları</h4>
                    
                    <div class="event-info-item">
                        <div class="event-info-icon"><i class="fas fa-calendar-alt"></i></div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Tarih</small>
                            <p class="mb-0 fw-bold text-dark"><?php echo $event_date->format('d.m.Y'); ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($event['time'])): ?>
                    <div class="event-info-item">
                        <div class="event-info-icon"><i class="fas fa-clock"></i></div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Saat</small>
                            <p class="mb-0 fw-bold text-dark"><?php echo date('H:i', strtotime($event['time'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($event['location'])): ?>
                    <div class="event-info-item">
                        <div class="event-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Konum</small>
                            <p class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($event['location']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($event['participants'])): ?>
                    <div class="event-info-item">
                        <div class="event-info-icon"><i class="fas fa-users"></i></div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Katılımcı</small>
                            <p class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($event['participants']); ?> Kişi</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($is_upcoming): ?>
                    <div class="mt-4 pt-3 border-top">
                        <a href="etkinlik-katil.php?id=<?php echo $event['id']; ?>" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-check-circle me-2"></i> Etkinliğe Katıl
                        </a>
                        <p class="text-center text-muted small mt-2 mb-0">Katılım ücretsizdir.</p>
                    </div>
                    <?php else: ?>
                    <div class="mt-4 pt-3 border-top">
                        <div class="alert alert-secondary border-0 mb-0 text-center">
                            <i class="fas fa-info-circle me-2"></i> Bu etkinlik geçmiş tarihlidir.
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Diğer Etkinlikler -->
        <?php if ($other_events): ?>
        <div class="mt-5 pt-5 border-top">
            <h3 class="fw-bold mb-4 text-center">Diğer Etkinlikler</h3>
            <div class="row g-4">
                <?php foreach ($other_events as $item): ?>
                <div class="col-md-4">
                    <div class="other-event-card">
                        <img src="https://tiki52tequesta.com/wp-content/uploads/2024/11/tribe-event-placeholder-image.svg" alt="<?php echo htmlspecialchars($item['title']); ?>" class="other-event-img">
                        <div class="other-event-body">
                            <div class="text-primary fw-bold small mb-2 text-uppercase"><?php echo date('d.m.Y', strtotime($item['date'])); ?></div>
                            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($item['title']); ?></h5>
                            <a href="etkinlik-detay.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-primary btn-sm rounded-pill mt-2">Detaylar</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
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