<?php
// ... (PHP content remains same as previous turn)
// Veritabanı bağlantısını dahil et
require 'database.php';
date_default_timezone_set('Europe/Istanbul');

// Veritabanı sorgularında hata kontrolü
function safeQuery($conn, $query) {
    try {
        $result = $conn->query($query);
        if (!$result) {
            return false;
        }
        return $result;
    } catch (Exception $e) {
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

// Temel Verileri Çek
$site = fetchData($conn, "SELECT * FROM site LIMIT 1");
$contact = fetchData($conn, "SELECT * FROM contact LIMIT 1");
$social_media = fetchData($conn, "SELECT * FROM social_media", true);
$whatsapp = $conn->query("SELECT * FROM whatsapp LIMIT 1")->fetch_assoc();

// Bağış Bildirimi İşlemi
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'notify_donation') {
    // Clear buffer and suppress warnings
    ob_clean();
    error_reporting(0);
    header('Content-Type: application/json');
    
    $name = trim($_POST['name'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    
    try {
        if ($name && $amount > 0) {
            // Ensure columns exist (Auto-fix for public page too)
            $cols = ['message' => 'TEXT', 'status' => "ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending'", 'donor_name' => 'VARCHAR(255)'];
            foreach($cols as $col => $def) {
                $chk = $conn->query("SHOW COLUMNS FROM donations LIKE '$col'");
                if($chk && $chk->num_rows == 0) $conn->query("ALTER TABLE donations ADD COLUMN $col $def");
            }

            $stmt = $conn->prepare("INSERT INTO donations (donor_name, amount, message, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
            $stmt->bind_param("sds", $name, $amount, $message);
            $stmt->execute();
            $stmt->close();
            
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Eksik bilgi']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Bağışları Çek (Onaylanmış ve Bekleyenler)
$recentDonations = fetchData($conn, "SELECT * FROM donations WHERE status IN ('completed', 'pending') ORDER BY created_at DESC LIMIT 10", true);

// İsim Sansürleme Fonksiyonu
function maskName($name) {
    if (!$name) return '';
    $parts = explode(' ', $name);
    $masked = '';
    foreach ($parts as $part) {
        if (mb_strlen($part, 'UTF-8') > 1) {
            $masked .= mb_substr($part, 0, 1, 'UTF-8') . str_repeat('*', 3) . ' ';
        } else {
            $masked .= $part . ' ';
        }
    }
    return trim($masked);
}

// Navigation
$navigationQuery = "SELECT * FROM navigation ORDER BY priority ASC, id ASC";
$navigation = fetchData($conn, $navigationQuery, true);

// Theme Colors
$defaultTheme = [
    'primary' => '#034f84', 'primary_light' => '#0469b3', 'primary_dark' => '#023a61',
    'secondary' => '#92a8d1', 'secondary_light' => '#b3c2e0', 'secondary_dark' => '#718dc2',
    'accent' => '#f7786b', 'accent_light' => '#ff9286', 'accent_dark' => '#e55d50',
    'dark' => '#343a40', 'light' => '#f8f9fa', 'primary_text' => '#ffffff',
    'secondary_text' => '#ffffff', 'accent_text' => '#ffffff'
];
$theme = $defaultTheme;

// Base Path
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

// Logo
$pageLogo = isset($site['logo']) ? $site['logo'] : '/system/image/logo-png.png';
if (strpos($pageLogo, '/') === 0) $pageLogo = $basePath . $pageLogo;

$pageTitle = "Bağış Yap - " . ($site['title'] ?? 'Hacıkışla Köyü Derneği');

// RGB Helper
function hexToRgb($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $r = hexdec($hex[0].$hex[0]); $g = hexdec($hex[1].$hex[1]); $b = hexdec($hex[2].$hex[2]);
    } else {
        $r = hexdec(substr($hex, 0, 2)); $g = hexdec(substr($hex, 2, 2)); $b = hexdec(substr($hex, 4, 2));
    }
    return "$r, $g, $b";
}
$primaryRgb = hexToRgb($theme['primary']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <!-- SEO Meta Tags -->
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Hacıkışla Köyü Derneği'ne bağış yaparak köyümüzün gelişimine katkıda bulunun. Online bağış, banka hesap bilgileri.">
    <meta name="keywords" content="hacıkışla, bağış, yardım, dernek bağışı, online bağış">
    <meta name="author" content="Dernek Yönetimi">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="<?php echo $pageTitle; ?>">
    <meta property="og:description" content="Hacıkışla Köyü Derneği'ne bağış yaparak köyümüzün gelişimine katkıda bulunun.">
    <meta property="og:image" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . $basePath; ?>/assets/images/og-image.jpg">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo $basePath; ?>/icon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo $basePath; ?>/assets/images/apple-touch-icon.png">
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    
    <style>
        /* Base Styles from index.php */
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        :root {
            --primary: <?php echo $theme['primary']; ?>;
            --primary-light: <?php echo $theme['primary_light']; ?>;
            --primary-dark: <?php echo $theme['primary_dark']; ?>;
            --primary-text: #ffffff;
            --secondary: <?php echo $theme['secondary']; ?>;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            --gradient-primary: linear-gradient(135deg, var(--primary), var(--primary-dark));
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --radius-xl: 1.5rem;
            --font-heading: 'Outfit', sans-serif;
            --font-body: 'Plus Jakarta Sans', sans-serif;
        }

        body { font-family: var(--font-body); background-color: var(--bg-body); color: var(--text-main); line-height: 1.6; overflow-x: hidden; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--font-heading); font-weight: 700; color: var(--text-main); }
        a { text-decoration: none; transition: all 0.3s ease; }

        /* Navbar */
        .navbar { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255, 255, 255, 0.3); padding: 1rem 0; transition: all 0.3s ease; box-shadow: var(--shadow-sm); }
        .navbar.scrolled { padding: 0.75rem 0; background: rgba(255, 255, 255, 0.95); box-shadow: var(--shadow-md); }
        .navbar-brand { font-family: var(--font-heading); font-weight: 800; color: var(--primary); font-size: 1.5rem; letter-spacing: -0.02em; }
        .nav-link { font-weight: 600; color: var(--text-secondary); padding: 0.5rem 1rem !important; border-radius: var(--radius-md); margin: 0 0.25rem; }
        .nav-link:hover, .nav-link.active { color: var(--primary); background: rgba(<?php echo $primaryRgb; ?>, 0.05); }
        
        .btn-modern { padding: 0.875rem 2rem; border-radius: 50px; font-weight: 600; letter-spacing: 0.01em; transition: all 0.3s; position: relative; overflow: hidden; }
        .btn-modern-primary { background: var(--gradient-primary); color: white; border: none; box-shadow: 0 10px 25px -5px rgba(<?php echo $primaryRgb; ?>, 0.4); }
        .btn-modern-primary:hover { transform: translateY(-2px); box-shadow: 0 15px 30px -5px rgba(<?php echo $primaryRgb; ?>, 0.5); color: white; }

        /* Footer */
        .footer { background: var(--text-main); color: white; padding: 5rem 0 2rem; border-top-left-radius: 2rem; border-top-right-radius: 2rem; margin-top: 4rem; }
        .footer h4, .footer h5 { color: white !important; }
        .footer a { color: rgba(255, 255, 255, 0.7); }
        .footer a:hover { color: white; padding-left: 5px; }

        /* Donation Specific Styles */
        .page-header {
            padding: 6rem 0 4rem;
            background: linear-gradient(135deg, rgba(<?php echo $primaryRgb; ?>, 0.05) 0%, transparent 100%);
            text-align: center;
        }
        
        .donation-card {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2.5rem;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .form-control { padding: 0.8rem 1rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(<?php echo $primaryRgb; ?>, 0.1); }
        
        .btn-donate {
            background: var(--gradient-primary);
            color: white;
            padding: 1rem;
            border-radius: 0.75rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            border: none;
        }
        .btn-donate:hover { transform: translateY(-2px); box-shadow: 0 10px 20px -5px rgba(<?php echo $primaryRgb; ?>, 0.3); color: white; }
        
        .table-custom {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid #f1f5f9;
        }
        .table-custom th { background: #f8fafc; padding: 1rem; font-weight: 600; color: var(--text-secondary); border-bottom: 1px solid #e2e8f0; }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .table-custom tr:last-child td { border-bottom: none; }
        
        .iban-box {
            display: none;
            background: var(--gradient-primary);
            color: white;
            padding: 1.5rem;
            border-radius: 1rem;
            margin-top: 1.5rem;
            animation: slideDown 0.3s ease-out;
        }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        .iban-number {
            background: rgba(255,255,255,0.2);
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-family: monospace;
            font-size: 1.1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1rem 0;
        }
        .copy-btn { background: rgba(255,255,255,0.3); border: none; color: white; padding: 0.25rem 0.75rem; border-radius: 0.25rem; font-size: 0.8rem; cursor: pointer; transition: all 0.2s; }
        .copy-btn:hover { background: rgba(255,255,255,0.5); }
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
                <span><?php echo $site['title'] ?? 'Hacıkışla Köyü Derneği'; ?></span>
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
                        <a href="bagis.php" class="btn btn-modern btn-modern-primary px-4 py-2 text-sm"><i class="fas fa-heart me-2"></i>Bağış Yap</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8" data-aos="fade-up">
                    <h1 class="display-4 mb-3">Bağış Yap</h1>
                    <p class="lead text-muted">Köyümüzün gelişimi ve dayanışması için desteklerinizi bekliyoruz. Her katkı, geleceğimize bir umut ışığıdır.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="container pb-5">
        <div class="row g-5">
            <!-- Donation Form -->
            <div class="col-lg-5" data-aos="fade-right">
                <div class="donation-card">
                    <h3 class="mb-4">Bağış Bilgileri</h3>
                    <form id="donationForm">
                        <div class="mb-3">
                            <label class="form-label">Adınız Soyadınız</label>
                            <input type="text" class="form-control" id="name" placeholder="Tam adınız" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bağış Tutarı (TL)</label>
                            <div class="input-group">
                                <span class="input-group-text border-0 bg-light">₺</span>
                                <input type="number" class="form-control" id="amount" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Mesajınız (Opsiyonel)</label>
                            <textarea class="form-control" id="message" rows="2" placeholder="İletmek istediğiniz not..."></textarea>
                        </div>
                        <button type="button" class="btn btn-donate" onclick="showIban()">
                            <i class="fas fa-check-circle me-2"></i>Bilgileri Göster & Bağışla
                        </button>
                    </form>

                    <div class="iban-box" id="ibanBox">
                        <h5 class="mb-3"><i class="fas fa-university me-2"></i>Banka Hesap Bilgileri</h5>
                        <p class="mb-1 text-white-50">ZİRAAT BANKASI</p>
                        <div class="iban-number">
                            <span id="ibanText">TR75 0001 0000 2097 5576 6450 01</span>
                            <button onclick="copyIban()" class="copy-btn"><i class="fas fa-copy me-1"></i>Kopyala</button>
                        </div>
                        <p class="mb-3 small"><strong>Alıcı:</strong> HACIKIŞLA KÖYÜ SOSYAL YARDIMLAŞMA VE KALKINDIRMA DERNEĞİ</p>
                        <div class="alert alert-light py-2 px-3 mb-0 small text-dark">
                            <i class="fas fa-info-circle me-1 text-primary"></i> Açıklama kısmına: <strong><span id="donorName">-</span> - HACIKISLADERNEGİ</strong> yazmayı unutmayınız.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Donations -->
            <div class="col-lg-7" data-aos="fade-left">
                <h3 class="mb-4">Son Bağışlar</h3>
                <div class="table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Bağışçı</th>
                                <th>Tutar</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentDonations)): ?>
                                <?php foreach ($recentDonations as $donation): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                                <i class="fas fa-user text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo $donation['anonymous'] ? 'Hayırsever' : htmlspecialchars(maskName($donation['donor_name'])); ?></div>
                                                <small class="text-muted"><?php echo $donation['message'] ? htmlspecialchars(substr($donation['message'], 0, 30)).'...' : 'Destekleriniz için teşekkürler'; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-success">+<?php echo number_format($donation['amount'], 2); ?> ₺</td>
                                    <td class="text-muted small"><?php echo date('d.m.Y', strtotime($donation['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5">
                                        <i class="fas fa-hand-holding-heart fa-3x text-muted mb-3 d-block"></i>
                                        <span class="text-muted">Henüz bağış bulunmuyor. İlk bağışçımız olun!</span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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

    <!-- Validation Modal -->
    <div class="modal fade" id="validationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 text-warning">
                        <i class="fas fa-exclamation-circle fa-3x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Eksik Bilgi</h5>
                    <p class="text-muted mb-4">Lütfen isim ve tutar alanlarını doldurunuz.</p>
                    <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">Tamam</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });
        
        // Navbar Scroll
        const navbar = document.querySelector('.navbar');
        window.addEventListener('scroll', function() {
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        function showIban() {
            const name = document.getElementById('name').value;
            const amount = document.getElementById('amount').value;
            const message = document.getElementById('message').value;
            
            if (!name || !amount) {
                new bootstrap.Modal(document.getElementById('validationModal')).show();
                return;
            }
            
            // Show IBAN immediately (User request)
            document.getElementById('donorName').innerText = name;
            const ibanBox = document.getElementById('ibanBox');
            ibanBox.style.display = 'block';
            ibanBox.scrollIntoView({behavior: 'smooth'});
            
            // Send Notification
            const formData = new FormData();
            formData.append('action', 'notify_donation');
            formData.append('name', name);
            formData.append('amount', amount);
            formData.append('message', message);

            const btn = document.querySelector('.btn-donate');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>İşleniyor...';

            fetch('bagis.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Bildirim İletildi';
                    const form = document.getElementById('donationForm');
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-success mt-3';
                    alert.innerHTML = 'Bildiriminiz sistemimize kaydedildi. Teşekkür ederiz.';
                    form.appendChild(alert);
                } else {
                    btn.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Hata Oluştu';
                    console.error('Save failed:', data.message);
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                btn.innerHTML = '<i class="fas fa-check me-2"></i>Bilgiler Gösterildi'; // Fallback text
            });
        }
        
        function copyIban() {
            const iban = document.getElementById('ibanText').innerText;
            navigator.clipboard.writeText(iban).then(() => {
                // Optional: Toast or simple feedback
                const btn = document.querySelector('.copy-btn');
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Kopyalandı';
                setTimeout(() => btn.innerHTML = originalHtml, 2000);
            });
        }
    </script>
</body>
</html>