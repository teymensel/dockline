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
$pageTitle = 'Gizlilik Politikası - ' . (isset($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği');
$pageDescription = 'Hacıkışla Köyü Derneği Gizlilik Politikası';
$pageAuthor = isset($site['author']) && !empty($site['author']) ? htmlspecialchars($site['author']) : 'Dernek Yönetimi';
$pageFavicon = isset($site['favicon']) && !empty($site['favicon']) ? htmlspecialchars($site['favicon']) : '/system/image/logo-png.png';
$pageLogo = isset($site['logo']) && !empty($site['logo']) ? htmlspecialchars($site['logo']) : '/system/image/logo-png.png';

// Base Path ayarı
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

if (!empty($basePath) && strpos($pageLogo, '/') === 0 && strpos($pageLogo, $basePath) !== 0) {
    $pageLogo = $basePath . $pageLogo;
}
if (!empty($basePath) && strpos($pageFavicon, '/') === 0 && strpos($pageFavicon, $basePath) !== 0) {
    $pageFavicon = $basePath . $pageFavicon;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="author" content="<?php echo $pageAuthor; ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $pageFavicon; ?>" type="image/x-icon">
    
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
        .policy-content { background: white; border-radius: 1rem; padding: 2.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .policy-content h2 { color: var(--primary); margin-top: 1.5rem; margin-bottom: 1rem; font-size: 1.5rem; }
        .policy-content h3 { font-size: 1.25rem; margin-top: 1.25rem; margin-bottom: 0.75rem; }
        .policy-content p { margin-bottom: 1rem; color: #475569; }
        .policy-content ul { margin-bottom: 1rem; color: #475569; }
        .policy-content li { margin-bottom: 0.5rem; }
        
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
                                <a class="nav-link" href="<?php echo htmlspecialchars($nav_item['url']); ?>">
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
                    <h1 class="display-5 fw-bold mb-3">Gizlilik Politikası</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb justify-content-center bg-transparent mb-0">
                            <li class="breadcrumb-item"><a href="index.php" class="text-white text-decoration-none">Ana Sayfa</a></li>
                            <li class="breadcrumb-item active text-white-50" aria-current="page">Gizlilik Politikası</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="policy-content">
                    <p class="lead">Son Güncelleme: <?php echo date('d.m.Y'); ?></p>
                    
                    <p>Hacıkışla Köyü Derneği ("Dernek", "Biz") olarak, gizliliğinize önem veriyoruz. Bu Gizlilik Politikası, web sitemizi (hacikislakoyu.org) ziyaret ettiğinizde kişisel verilerinizin nasıl toplandığını, kullanıldığını ve korunduğunu açıklamaktadır.</p>

                    <h2>1. Toplanan Bilgiler</h2>
                    <p>Web sitemizi ziyaret ettiğinizde, aşağıdaki türde bilgileri toplayabiliriz:</p>
                    <ul>
                        <li><strong>Kişisel Bilgiler:</strong> İletişim formu, bağış formu veya üyelik formu aracılığıyla bize sağladığınız ad, e-posta adresi, telefon numarası gibi bilgiler.</li>
                        <li><strong>Otomatik Bilgiler:</strong> IP adresi, tarayıcı türü, ziyaret süresi ve gezindiğiniz sayfalar gibi teknik veriler çerezler aracılığıyla toplanabilir.</li>
                    </ul>

                    <h2>2. Bilgilerin Kullanımı</h2>
                    <p>Topladığımız bilgileri aşağıdaki amaçlar için kullanabiliriz:</p>
                    <ul>
                        <li>Sizinle iletişime geçmek ve sorularınızı yanıtlamak.</li>
                        <li>Dernek faaliyetleri hakkında bilgilendirme yapmak.</li>
                        <li>Web sitesi deneyimini iyileştirmek ve analiz etmek.</li>
                        <li>Yasal yükümlülükleri yerine getirmek.</li>
                    </ul>

                    <h2>3. Bilgilerin Paylaşımı</h2>
                    <p>Kişisel bilgilerinizi üçüncü taraflarla satmayız veya kiralamayız. Ancak, yasal zorunluluklar veya hizmet sağlayıcılarımızla (örneğin hosting firması) işbirliği gerektiren durumlarda bilgileriniz paylaşılabilir.</p>

                    <h2>4. Veri Güvenliği</h2>
                    <p>Bilgilerinizin güvenliğini sağlamak için uygun teknik ve idari tedbirleri almaktayız. Ancak, internet üzerinden yapılan veri iletiminin %100 güvenli olduğunu garanti edemeyiz.</p>

                    <h2>5. Haklarınız</h2>
                    <p>Kişisel verileriniz üzerinde erişim, düzeltme, silme ve işlenmesini kısıtlama haklarına sahipsiniz. Bu haklarınızı kullanmak için bizimle iletişime geçebilirsiniz.</p>

                    <h2>6. İletişim</h2>
                    <p>Bu Gizlilik Politikası hakkında sorularınız varsa, lütfen bizimle iletişime geçin:</p>
                    <p>
                        <strong>E-posta:</strong> <?php echo htmlspecialchars($contact['email'] ?? 'info@hacikislakoyu.org'); ?><br>
                        <strong>Telefon:</strong> <?php echo htmlspecialchars($contact['phone'] ?? ''); ?>
                    </p>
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
                    <a href="privacy-policy.php" class="text-white-50 me-3">Gizlilik Politikası</a>
                    <a href="cookie-policy.php" class="text-white-50 me-3">Çerez Politikası</a>
                    <a href="terms-of-policy.php" class="text-white-50">Kullanım Koşulları</a>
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
