
<?php
// Doğrudan erişimi engelle
if (!defined('INCLUDED') && basename($_SERVER['PHP_SELF']) == 'header.php') {
    header('HTTP/1.0 403 Forbidden');
    exit('Bu dosyaya doğrudan erişim yasaktır.');
}
?>
<!DOCTYPE html>
<html lang="<?php echo isset($pageLang) ? $pageLang : 'tr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    <!-- SEO Meta Tags -->
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Hacıkışla Köyü Derneği'; ?></title>
    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Hacıkışla Köyü Derneği resmi web sitesi'; ?>">
    <meta name="keywords" content="<?php echo isset($pageKeywords) ? $pageKeywords : 'dernek, köy, yardım, dayanışma, hacıkışla'; ?>">
    <meta name="author" content="<?php echo isset($pageAuthor) ? $pageAuthor : 'Dernek Yönetimi'; ?>">
    <link rel="canonical" href="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="og:title" content="<?php echo isset($pageTitle) ? $pageTitle : 'Hacıkışla Köyü Derneği'; ?>">
    <meta property="og:description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Hacıkışla Köyü Derneği resmi web sitesi'; ?>">
    <meta property="og:image" content="<?php echo isset($pageOgImage) ? $pageOgImage : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . (isset($basePath) ? $basePath : '') . '/assets/images/og-image.jpg'); ?>">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="Hacıkışla Köyü Derneği">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">
    <meta property="twitter:title" content="<?php echo isset($pageTitle) ? $pageTitle : 'Hacıkışla Köyü Derneği'; ?>">
    <meta property="twitter:description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Hacıkışla Köyü Derneği resmi web sitesi'; ?>">
    <meta property="twitter:image" content="<?php echo isset($pageOgImage) ? $pageOgImage : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . (isset($basePath) ? $basePath : '') . '/assets/images/twitter-image.jpg'); ?>">
    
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
      "url": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . (isset($basePath) ? $basePath : ''); ?>",
      "logo": "<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . (isset($basePath) ? $basePath : ''); ?>/system/image/logo-png.png",
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "+905557067681",
        "contactType": "customer service",
        "areaServed": "TR",
        "availableLanguage": "Turkish"
      },
      "sameAs": [
        "https://www.facebook.com/hacikislakoyudernegi",
        "https://www.instagram.com/hacikislakoyudernegi"
      ]
    }
    </script>
    <!-- Preload Critical Resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" as="style">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <?php if (isset($additionalStyles) && is_array($additionalStyles)): ?>
        <?php foreach ($additionalStyles as $style): ?>
            <link href="<?php echo $style; ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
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
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
            /* Text Colors */
            --text-dark: #212529;
            --text-muted: #6c757d;
            --text-light: #f8f9fa;
            /* Background Colors */
            --bg-light: #f8f9fa;
            --bg-dark: #212529;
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
            --shadow-sm: 0 .125rem .25rem rgba(0, 0, 0, .075);
            --shadow: 0 .5rem 1rem rgba(0, 0, 0, .15);
            --shadow-lg: 0 1rem 3rem rgba(0, 0, 0, .175);
            --shadow-primary: 0 .5rem 1rem rgba(<?php echo $primaryRgb; ?>, .15);
            --shadow-accent: 0 .5rem 1rem rgba(<?php echo $accentRgb; ?>, .15);
            /* Border Radius */
            --border-radius-sm: .25rem;
            --border-radius: .5rem;
            --border-radius-lg: 1rem;
            --border-radius-xl: 1.5rem;
            --border-radius-2xl: 2rem;
            --border-radius-pill: 50rem;
            --border-radius-circle: 50%;
            /* Spacing */
            --spacing-1: .25rem;
            --spacing-2: .5rem;
            --spacing-3: 1rem;
            --spacing-4: 1.5rem;
            --spacing-5: 3rem;
            /* Transitions */
            --transition-base: all .2s ease-in-out;
            --transition-slow: all .3s ease-in-out;
            --transition-slower: all .5s ease-in-out;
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
            --font-primary: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            --font-secondary: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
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
            font-size: clamp(2rem, 5vw, 3.5rem);
        }
        h2 {
            font-size: clamp(1.75rem, 4vw, 2.5rem);
        }
        h3 {
            font-size: clamp(1.5rem, 3vw, 2rem);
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
            text-decoration: underline;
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
/* Selection - Daha Hoş Renk */
::selection {
    background-color: rgba(var(--primary-rgb), 0.5); /* Ana rengin hafif saydam versiyonu */
    color: var(--text-dark);
    text-shadow: none;
}

::-moz-selection {
    background-color: rgba(var(--primary-rgb), 0.5);
    color: var(--text-dark);
    text-shadow: none;
}
        /* Container */
        .container-custom {
            width: 100%;
            padding-right: var(--spacing-3);
            padding-left: var(--spacing-3);
            margin-right: auto;
            margin-left: auto;
        }
        @media (min-width: 576px) {
            .container-custom {
                max-width: var(--container-max-width-xs);
            }
        }
        @media (min-width: 768px) {
            .container-custom {
                max-width: var(--container-max-width-sm);
            }
        }
        @media (min-width: 992px) {
            .container-custom {
                max-width: var(--container-max-width-md);
            }
        }
        @media (min-width: 1200px) {
            .container-custom {
                max-width: var(--container-max-width-lg);
            }
        }
        @media (min-width: 1400px) {
            .container-custom {
                max-width: var(--container-max-width-xl);
            }
        }
        /* Buttons */
        .btn {
            font-weight: 500;
            padding: 0.5rem 1.5rem;
            border-radius: var(--border-radius);
            transition: var(--transition-base);
            text-transform: none;
            box-shadow: none;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            color: var(--primary-text);
            box-shadow: 0 4px 10px rgba(var(--primary-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-secondary {
            background-color: var(--secondary);
            border-color: var(--secondary);
            color: var(--secondary-text);
        }
        .btn-secondary:hover, .btn-secondary:focus {
            background-color: var(--secondary-dark);
            border-color: var(--secondary-dark);
            color: var(--secondary-text);
            box-shadow: 0 4px 10px rgba(var(--secondary-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-accent {
            background-color: var(--accent);
            border-color: var(--accent);
            color: var(--accent-text);
        }
        .btn-accent:hover, .btn-accent:focus {
            background-color: var(--accent-dark);
            border-color: var(--accent-dark);
            color: var(--accent-text);
            box-shadow: 0 4px 10px rgba(var(--accent-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus {
            background-color: var(--primary);
            border-color: var(--primary);
            color: var(--primary-text);
            box-shadow: 0 4px 10px rgba(var(--primary-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-outline-secondary {
            color: var(--secondary);
            border-color: var(--secondary);
        }
        .btn-outline-secondary:hover, .btn-outline-secondary:focus {
            background-color: var(--secondary);
            border-color: var(--secondary);
            color: var(--secondary-text);
            box-shadow: 0 4px 10px rgba(var(--secondary-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-outline-accent {
            color: var(--accent);
            border-color: var(--accent);
        }
        .btn-outline-accent:hover, .btn-outline-accent:focus {
            background-color: var(--accent);
            border-color: var(--accent);
            color: var(--accent-text);
            box-shadow: 0 4px 10px rgba(var(--accent-rgb), 0.3);
            transform: translateY(-2px);
        }
        .btn-link {
            color: var(--primary);
            text-decoration: none;
            padding: 0;
            font-weight: 500;
        }
        .btn-link:hover, .btn-link:focus {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        .btn-lg {
            padding: 0.75rem 2rem;
            font-size: 1.1rem;
        }
        .btn-sm {
            padding: 0.25rem 1rem;
            font-size: 0.875rem;
        }
        /* Cards */
        .card {
            border: none;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            transition: var(--transition-base);
            box-shadow: var(--shadow-sm);
            height: 100%;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        .card-body {
            padding: 1.5rem;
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
            padding: 1rem 1.5rem;
        }
        /* Badges */
        .badge {
            font-weight: 500;
            padding: 0.35em 0.65em;
            border-radius: var(--border-radius-pill);
        }
        .badge-primary {
            background-color: var(--primary);
            color: var(--primary-text);
        }
        .badge-secondary {
            background-color: var(--secondary);
            color: var(--secondary-text);
        }
        .badge-accent {
            background-color: var(--accent);
            color: var(--accent-text);
        }
        /* Alerts */
        .alert {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
        }
        .alert-primary {
            background-color: rgba(var(--primary-rgb), 0.1);
            color: var(--primary-dark);
        }
        .alert-secondary {
            background-color: rgba(var(--secondary-rgb), 0.1);
            color: var(--secondary-dark);
        }
        .alert-accent {
            background-color: rgba(var(--accent-rgb), 0.1);
            color: var(--accent-dark);
        }
        /* Forms */
        .form-control {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            transition: var(--transition-base);
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(var(--primary-rgb), 0.25);
        }
        .form-label {
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .form-text {
            color: var(--text-muted);
        }
        /* Top Bar */
        .top-bar {
            background: var(--gradient-primary);
            color: var(--primary-text);
            padding: 0.5rem 0;
            font-size: 0.875rem;
            position: relative;
            z-index: var(--z-fixed);
        }
        .top-bar a {
            color: var(--primary-text);
            text-decoration: none;
            transition: var(--transition-base);
        }
        .top-bar a:hover {
            opacity: 0.8;
        }
        .top-bar .social-links a {
            margin-left: 0.75rem;
            font-size: 1rem;
        }
/* Navbar - Bootstrap Uyumlu Profesyonel Versiyon */
.navbar {
    background-color: var(--white);
    box-shadow: var(--shadow-sm);
    padding: 0.75rem 0;
    transition: var(--transition-base);
    z-index: var(--z-fixed);
}

.navbar.scrolled {
    padding: 0.5rem 0;
    box-shadow: var(--shadow);
}

.navbar-brand {
    display: flex;
    align-items: center;
    font-weight: 700;
    color: var(--primary);
    font-size: 1.25rem;
    padding: 0;
}

.navbar-brand:hover {
    color: var(--primary-dark);
}

.navbar-brand img {
    height: 45px;
    width: auto;
    object-fit: contain;
    transition: var(--transition-base);
}

.navbar.scrolled .navbar-brand img {
    height: 38px;
}

.navbar-nav {
    margin-left: auto;
}

.navbar-nav .nav-item {
    margin: 0 0.125rem;
}

.navbar-nav .nav-link {
    color: var(--text-dark);
    font-weight: 500;
    padding: 0.5rem 0.75rem;
    position: relative;
    transition: var(--transition-base);
    font-size: 0.95rem;
}

.navbar-nav .nav-link:hover, 
.navbar-nav .nav-link.active {
    color: var(--primary);
}

/* Özel alt çizgi - Bootstrap'ın varsayılan alt çizgisini kaldırıyoruz */
.navbar-nav .nav-link:focus {
    outline: none;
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
    opacity: 0;
}

.navbar-nav .nav-link:hover::after, 
.navbar-nav .nav-link.active::after {
    width: 30px;
    opacity: 1;
}

/* Özel 3 çizgili hamburger menü */
.custom-toggler {
    border: none;
    padding: 0.25rem;
    width: 40px;
    height: 34px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background-color: transparent;
}

.custom-toggler:focus {
    box-shadow: none;
    outline: none;
}

.toggler-line {
    display: block;
    width: 100%;
    height: 3px;
    background-color: var(--primary);
    border-radius: 3px;
    transition: var(--transition-base);
}

/* Giriş/Üye Ol Butonları */
.auth-buttons {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
}

.auth-buttons .btn {
    padding: 0.4rem 1rem;
    font-weight: 500;
    font-size: 0.875rem;
    border-radius: var(--border-radius);
    transition: var(--transition-base);
}

.auth-buttons .btn:hover {
    transform: translateY(-2px);
}

.auth-buttons .btn-outline-primary:hover {
    background-color: var(--primary-light);
    border-color: var(--primary-light);
}

/* Responsive Düzenlemeler */
@media (max-width: 991.98px) {
    .navbar-collapse {
        background-color: var(--white);
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow);
        padding: 1rem;
        margin-top: 0.5rem;
    }
    
    .navbar-nav .nav-link {
        padding: 0.75rem 1rem;
    }
    
    .navbar-nav .nav-link::after {
        left: 1rem;
        transform: none;
    }
    
    .navbar-nav .nav-link:hover::after, 
    .navbar-nav .nav-link.active::after {
        width: 30px;
    }
    
    .auth-buttons {
        flex-direction: row;
        width: 100%;
        margin-top: 0.75rem;
        padding: 0.5rem 1rem;
    }
    
    .auth-buttons .btn {
        flex: 1;
    }
}

@media (max-width: 575.98px) {
    .navbar-brand img {
        height: 38px;
    }
    
    .navbar.scrolled .navbar-brand img {
        height: 32px;
    }
    
    .auth-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .auth-buttons .btn {
        width: 100%;
        margin: 0 !important;
    }
}

/* Hero Section - Profesyonel Versiyon (Orijinal Renklerle) */
.hero-section {
    position: relative;
    background-color: var(--primary); /* Orijinal renk değeri korundu */
    color: var(--primary-text);
    padding: 5rem 0;
    overflow: hidden;
    box-shadow: inset 0 -10px 20px -5px rgba(0, 0, 0, 0.1);
}

.hero-content {
    position: relative;
    z-index: 2;
    padding-right: 2rem;
}

.hero-title {
    font-size: clamp(2.5rem, 6vw, 4rem); /* Orijinal font boyutu korundu */
    font-weight: 800;
    margin-bottom: 1.5rem;
    color: var(--primary-text);
    line-height: 1.1;
    letter-spacing: -0.02em;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.hero-subtitle {
    font-size: clamp(1.25rem, 3vw, 1.75rem);
    margin-bottom: 2rem; /* Orijinal margin değeri korundu */
    opacity: 0.9; /* Orijinal opacity değeri korundu */
    font-weight: 400;
    line-height: 1.5;
    max-width: 90%;
}

.hero-buttons {
    display: flex;
    gap: 1rem; /* Orijinal gap değeri korundu */
    flex-wrap: wrap;
}

.hero-buttons .btn {
    padding: 0.75rem 2rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.hero-buttons .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
}

.hero-buttons .btn-light {
    background: rgba(255, 255, 255, 0.95);
    border-color: transparent;
    color: var(--primary);
}

.hero-buttons .btn-outline-light {
    border-width: 2px;
}

.hero-buttons .btn-outline-light:hover {
    background-color: rgba(255, 255, 255, 0.15);
}

.hero-image {
    position: relative;
    z-index: 2;
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-lg); /* Orijinal gölge değeri korundu */
    transition: transform 0.4s ease;
}

.hero-image:hover {
    transform: translateY(-5px);
}

.hero-image::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(0, 0, 0, 0.1), transparent);
    z-index: 3;
}

.hero-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: var(--border-radius-lg);
    pointer-events: none; /* Tıklama olaylarını devre dışı bırakır */
    user-select: none; /* Seçilmesini engeller */
    transition: transform 0.5s ease;
}

.hero-image:hover img {
    transform: scale(1.03);
}

/* Responsive düzenlemeler */
@media (max-width: 991.98px) {
    .hero-section {
        padding: 5rem 0 4rem;
    }
    
    .hero-content {
        padding-right: 0;
        text-align: center;
        margin-bottom: 3rem;
    }
    
    .hero-subtitle {
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
    }
    
    .hero-buttons {
        justify-content: center;
    }
    
    .hero-image {
        max-width: 90%;
        margin: 0 auto;
    }
}

/* Tablet için ek düzenlemeler */
@media (min-width: 768px) and (max-width: 991.98px) {
    .hero-image {
        max-width: 80%;
    }
}

/* Küçük ekranlar için ek düzenlemeler */
@media (max-width: 575.98px) {
    .hero-section {
        padding: 4rem 0 3rem;
    }
    
    .hero-title {
        font-size: clamp(2rem, 8vw, 3rem);
    }
    
    .hero-subtitle {
        font-size: clamp(1.1rem, 4vw, 1.5rem);
    }
    
    .hero-buttons .btn {
        width: 100%;
        margin-bottom: 0.75rem;
    }
}
        /* Features Section */
        .features-section {
            padding: 5rem 0;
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
        .feature-card {
            text-align: center;
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow);
        }
        .feature-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
            border-radius: var(--border-radius-circle);
            font-size: 2rem;
        }
        .feature-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        /* About Section */
        .about-section {
            padding: 5rem 0;
            background-color: var(--bg-light);
        }
        .about-content {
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
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
        }
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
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
        /* Services Section */
        .services-section {
            padding: 5rem 0;
            background-color: var(--white);
        }
        .service-card {
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow-sm);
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
            box-shadow: var(--shadow);
        }
        .service-card:hover::before {
            opacity: 0.05;
        }
        .service-icon {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            transition: var(--transition-base);
        }
        .service-card:hover .service-icon {
            transform: scale(1.1);
        }
        .service-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        /* Projects Section */
        .projects-section {
            padding: 5rem 0;
            background-color: var(--bg-light);
        }
        .project-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            background-color: var(--white);
        }
        .project-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow);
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
            padding: 1.5rem;
            background-color: var(--white);
        }
        /* Testimonials Section */
        .testimonials-section {
            padding: 5rem 0;
            background-color: var(--white);
            position: relative;
            overflow: hidden;
        }
        .testimonials-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://img.freepik.com/free-vector/abstract-lines-geometric-pattern_1035-8331.jpg?ga=GA1.1.479255794.1744298672&semt=ais_hybrid&w=740');
            opacity: 0.05;
            z-index: 1;
        }
        .testimonial-card {
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            background-color: var(--white);
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            height: 100%;
            position: relative;
            z-index: 2;
        }
        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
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
        /* News Section */
        .news-section {
            padding: 5rem 0;
            background-color: var(--bg-light);
        }
        .news-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            height: 100%;
            background-color: var(--white);
            display: flex;
            flex-direction: column;
        }
        .news-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow);
        }
        .news-image {
            position: relative;
            overflow: hidden;
            height: 200px;
        }
        .news-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        .news-card:hover .news-image img {
            transform: scale(1.1);
        }
        .news-date {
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
        .news-content {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .news-title {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            font-weight: 600;
            line-height: 1.4;
        }
        .news-excerpt {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            flex-grow: 1;
        }
        .news-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
            margin-top: auto;
        }
        .news-author {
            display: flex;
            align-items: center;
        }
        .news-author-avatar {
            width: 30px;
            height: 30px;
            border-radius: var(--border-radius-circle);
            overflow: hidden;
            margin-right: 0.5rem;
        }
        .news-author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .news-author-name {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        .news-category {
            font-size: 0.875rem;
            color: var(--primary);
            font-weight: 500;
        }
        /* Events Section */
        .events-section {
            padding: 5rem 0;
            background-color: var(--white);
        }
        .event-card {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            height: 100%;
            background-color: var(--white);
            display: flex;
            flex-direction: column;
        }
        .event-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow);
        }
        .event-header {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }
        .event-date {
            min-width: 80px;
            height: 80px;
            background-color: var(--primary);
            color: var(--primary-text);
            border-radius: var(--border-radius);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            text-align: center;
            flex-shrink: 0;
        }
        .event-day {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1;
        }
        .event-month {
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .event-title-wrapper {
            flex-grow: 1;
        }
        .event-title-wrapper h5 {
            margin-bottom: 0.5rem;
            font-size: 1.25rem;
        }
        .event-location {
            display: flex;
            align-items: center;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        .event-location i {
            margin-right: 0.5rem;
            color: var(--primary);
        }
        .event-content {
            padding: 1.5rem;
            flex-grow: 1;
        }
        .event-description {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }
        .event-details {
            margin-bottom: 1.5rem;
        }
        .event-detail {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.875rem;
        }
        .event-detail i {
            width: 20px;
            margin-right: 0.75rem;
            color: var(--primary);
        }
        .event-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        /* Gallery Section */
        .gallery-section {
            padding: 5rem 0;
            background-color: var(--bg-light);
        }
        .gallery-item {
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-base);
            position: relative;
            cursor: pointer;
            height: 250px;
            margin-bottom: 1.5rem;
        }
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        .gallery-item:hover img {
            transform: scale(1.1);
        }
        .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(var(--primary-rgb), 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: var(--transition-base);
        }
        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }
        .gallery-icon {
            color: var(--white);
            font-size: 2rem;
        }
        /* Contact Section */
        .contact-section {
            padding: 5rem 0;
            background-color: var(--white);
        }
        .contact-info {
            padding: 2rem;
            background-color: var(--primary);
            color: var(--primary-text);
            border-radius: var(--border-radius-lg);
            height: 100%;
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
            background-color: var(--primary-text);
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
            padding: 2rem;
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
            height: 60px;
        }
        .footer-about {
            margin-bottom: 2rem;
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
/* WhatsApp Widget - Sol Tarafta Konumlandırılmış Versiyon */
.whatsapp-box {
    position: fixed;
    bottom: 25px;
    left: 25px; /* right yerine left kullanıldı */
    z-index: 1000;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    transition: all 0.3s ease;
}

/* Ana buton tasarımı */
.whatsapp-trigger {
    width: 60px;
    height: 60px;
    background-color: #25D366;
    border-radius: 50%;
    border: none;
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.35);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: white;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}

.whatsapp-trigger:hover {
    transform: scale(1.08) translateY(-3px);
    box-shadow: 0 6px 16px rgba(37, 211, 102, 0.4);
}

/* Dalgalanma efekti */
.whatsapp-trigger:after {
    content: "";
    position: absolute;
    width: 100%;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    transform: scale(0);
    animation: ripple 2s infinite;
}

@keyframes ripple {
    0% {
        transform: scale(0.85);
        opacity: 1;
    }
    100% {
        transform: scale(1.5);
        opacity: 0;
    }
}

/* İçerik kutusu - Sol tarafta konumlandırılmış */
.whatsapp-content {
    position: absolute;
    bottom: 80px;
    left: 0; /* right yerine left kullanıldı */
    width: 340px;
    background: #F0F2F5;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    display: none;
    overflow: hidden;
    transition: all 0.3s ease;
    transform-origin: bottom left; /* bottom right yerine bottom left kullanıldı */
    animation: popup 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
}

/* Popup animasyonu - Sol taraf için düzenlendi */
@keyframes popup {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* Mesaj baloncuğu - Sol taraf için düzenlendi */
.message-bubble {
    background: #ffffff;
    padding: 10px 14px;
    border-radius: 10px 10px 10px 0; /* Sağ alt köşe yerine sol alt köşe yuvarlak */
    max-width: 85%;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    position: relative;
}

/* Mobil cihazlar için düzenleme */
@media (max-width: 480px) {
    .whatsapp-content {
        width: calc(100vw - 40px);
        left: -20px; /* right yerine left kullanıldı */
        bottom: 70px;
    }
    
    .whatsapp-trigger {
        width: 50px;
        height: 50px;
        font-size: 24px;
    }
}

@keyframes popup {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* Başlık bölümü */
.whatsapp-header {
    background: linear-gradient(135deg, #128C7E, #075E54);
    color: white;
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.whatsapp-profile {
    display: flex;
    align-items: center;
    gap: 14px;
}

/* Logoya tıklanmasını engelleme */
.whatsapp-profile img {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    pointer-events: none; /* Tıklama olaylarını devre dışı bırakır */
    user-select: none; /* Seçilmesini engeller */
}

.whatsapp-profile-info h6 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    letter-spacing: 0.2px;
}

.whatsapp-profile-info small {
    font-size: 12px;
    opacity: 0.9;
    display: block;
    margin-top: 3px;
}

.whatsapp-close {
    background: none;
    border: none;
    color: white;
    font-size: 22px;
    cursor: pointer;
    padding: 0;
    line-height: 1;
    opacity: 0.8;
    transition: all 0.2s ease;
}

.whatsapp-close:hover {
    opacity: 1;
    transform: scale(1.1);
}

/* Sohbet bölümü */
.whatsapp-chat {
    padding: 20px;
    background: url("data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABgAAAAYCAYAAADgdz34AAAAAXNSR0IArs4c6QAAAFBlWElmTU0AKgAAAAgAAgESAAMAAAABAAEAAIdpAAQAAAABAAAAJgAAAAAAA6ABAAMAAAABAAEAAKACAAQAAAABAAAAGKADAAQAAAABAAAAGAAAAAC4L3LcAAAACXBIWXMAAAsTAAALEwEAmpwYAAABWWlUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPHg6eG1wbWV0YSB4bWxuczp4PSJhZG9iZTpuczptZXRhLyIgeDp4bXB0az0iWE1QIENvcmUgNi4wLjAiPgogICA8cmRmOlJERiB4bWxuczpyZGY9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkvMDIvMjItcmRmLXN5bnRheC1ucyMiPgogICAgICA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0iIgogICAgICAgICAgICB4bWxuczp0aWZmPSJodHRwOi8vbnMuYWRvYmUuY29tL3RpZmYvMS4wLyI+CiAgICAgICAgIDx0aWZmOk9yaWVudGF0aW9uPjE8L3RpZmY6T3JpZW50YXRpb24+CiAgICAgIDwvcmRmOkRlc2NyaXB0aW9uPgogICA8L3JkZjpSREY+CjwveDp4bXBtZXRhPgoZXuEHAAAA5klEQVRIDWNgGAW0BIwMDAyM9LKcBY0zEygjGpqLjPNAOQzEGMzEwMBgxsDA0MLAwLiZgYHpJAMDw2mgvBwDA+N/YgyB6WFkYJwENFeEgYHpDQMDQxvQkiYGBsbbQPn/xBiCrIeJgYGpnIGB8RADA0M+0KC9DAwMRcQaAlLPwsDAlAk09A0DA1Mw0JATDAyMPsQaAlLPzMDAWAJ08iwDA6Md0JCHQEMCiDUEWT0bUM6VgYFxPwMDkzPQkNtAQ4KJNQSunpGBUQUoH8DAwLwOaIgjsYag2M7AwDSLXNtHNTMwAABZJTqOKFydkwAAAABJRU5ErkJggg==");
    min-height: 250px;
    background-color: #E4DDD1;
}

/* Chat time için düzeltilmiş CSS */
.chat-time {
    text-align: center;
    color: rgba(0, 0, 0, 0.5);
    font-size: 12px;
    margin-bottom: 16px;
    font-weight: 500;
    background: rgba(225, 245, 254, 0.4);
    padding: 4px 10px;
    border-radius: 12px;
    display: block; /* inline-block yerine block kullanıyoruz */
    margin-left: auto;
    margin-right: auto;
    width: fit-content; /* auto yerine fit-content kullanıyoruz */
}

.chat-message {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 16px;
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.message-bubble {
    background: #ffffff;
    padding: 10px 14px;
    border-radius: 10px 10px 10px 0;
    max-width: 85%;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    position: relative;
}

.message-bubble p {
    margin: 0;
    padding: 3px 0;
    color: #303030;
    font-size: 14px;
    line-height: 1.5;
}

/* Alt bölüm */
.whatsapp-footer {
    padding: 16px;
    background: white;
    border-top: 1px solid rgba(0,0,0,0.08);
}

.whatsapp-start-btn {
    display: block;
    background: linear-gradient(135deg, #25D366, #128C7E);
    color: white;
    text-decoration: none;
    padding: 14px;
    text-align: center;
    border-radius: 30px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(37, 211, 102, 0.3);
    letter-spacing: 0.3px;
    text-transform: uppercase;
}

.whatsapp-start-btn:hover {
    background: linear-gradient(135deg, #22c15e, #0e7a6c);
    color: white;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.4);
    transform: translateY(-2px);
}

/* WhatsApp ikonu için */
.whatsapp-icon {
    display: inline-block;
    margin-right: 8px;
    vertical-align: middle;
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
        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        @keyframes zoomIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        /* Responsive Styles */
        @media (max-width: 1199.98px) {
            .hero-section {
                padding: 4rem 0;
            }
            .section-title {
                margin-bottom: 2.5rem;
            }
            .feature-card {
                padding: 1.5rem;
            }
            .feature-icon {
                width: 70px;
                height: 70px;
                font-size: 1.75rem;
            }
            .about-content {
                padding: 1.5rem;
            }
            .stat-value {
                font-size: 2rem;
            }
            .service-card {
                padding: 1.5rem;
            }
            .service-icon {
                font-size: 2rem;
            }
            .project-image {
                height: 220px;
            }
            .testimonial-card {
                padding: 1.5rem;
            }
            .news-image {
                height: 180px;
            }
            .gallery-item {
                height: 220px;
            }
            .contact-info, .contact-form {
                padding: 1.5rem;
            }
            .footer {
                padding-top: 4rem;
            }
        }
        @media (max-width: 991.98px) {
            .hero-section {
                padding: 3rem 0;
            }
            .hero-image {
                margin-top: 2rem;
            }
            .section-title {
                margin-bottom: 2rem;
            }
            .feature-card {
                margin-bottom: 1.5rem;
            }
            .about-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .service-card {
                margin-bottom: 1.5rem;
            }
            .project-card {
                margin-bottom: 1.5rem;
            }
            .testimonial-card {
                margin-bottom: 1.5rem;
            }
            .news-card {
                margin-bottom: 1.5rem;
            }
            .event-card {
                margin-bottom: 1.5rem;
            }
            .gallery-item {
                height: 200px;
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
                padding: 2.5rem 0;
            }
            .hero-title {
                font-size: clamp(2rem, 5vw, 3rem);
            }
            .hero-subtitle {
                font-size: clamp(1rem, 2.5vw, 1.5rem);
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
            .event-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .event-date {
                margin-right: 0;
                margin-bottom: 1rem;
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
        }
        @media (max-width: 575.98px) {
            .hero-buttons {
                flex-direction: column;
                gap: 0.5rem;
                width: 100%;
            }
            .hero-buttons .btn {
                width: 100%;
            }
            .feature-icon {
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
            ```css
            .gallery-item {
                height: 180px;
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
            .event-footer {
                flex-direction: column;
                gap: 0.75rem;
            }
            .event-footer .btn {
                width: 100%;
            }
            .navbar-brand img {
                height: 40px;
            }
            .navbar.scrolled .navbar-brand img {
                height: 35px;
            }
            .top-bar {
                display: none;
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
    <?php if (isset($customCSS)): ?>
        <style>
            <?php echo $customCSS; ?>
        </style>
    <?php endif; ?>
</head>
<body>
    <!-- Preloader
    <div class="preloader" id="preloader">
        <div class="preloader-spinner"></div>
    </div>
 -->
    <!-- Top Bar -->
    <div class="top-bar d-none d-md-block">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="d-flex flex-wrap align-items-center">
                        <?php if (isset($contact) && isset($contact['phone'])): ?>
                            <span class="me-3 mb-1 mb-md-0"><i class="fas fa-phone-alt me-2"></i><?php echo htmlspecialchars($contact['phone']); ?></span>
                        <?php endif; ?>
                        
                        <?php if (isset($contact) && isset($contact['email'])): ?>
                            <span class="me-3 mb-1 mb-md-0"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($contact['email']); ?></span>
                        <?php endif; ?>
                        
                        <?php if (isset($contact) && isset($contact['address_short'])): ?>
                            <span><i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($contact['address_short']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6 text-md-end mt-2 mt-md-0">
                    <div class="d-flex justify-content-md-end align-items-center flex-wrap">
                        <span class="me-3 mb-1 mb-md-0" id="current-date-time"></span>
                        <div class="social-links">
                            <?php if (isset($social_media) && is_array($social_media)): ?>
                                <?php foreach ($social_media as $social): ?>
                                    <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                                        <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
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
                <img src="<?php echo isset($pageLogo) ? $pageLogo : '/system/image/logo-png.png'; ?>" alt="<?php echo isset($pageTitle) ? $pageTitle : 'Hacıkışla Köyü Derneği'; ?> Logo">
                <span class="d-none d-md-inline-block ms-2"><?php echo isset($site['title']) ? htmlspecialchars($site['title']) : 'Hacıkışla Köyü Derneği'; ?></span>
            </a>
            <!-- 3 çizgili hamburger menü -->
            <button class="navbar-toggler custom-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="toggler-line"></span>
                <span class="toggler-line"></span>
                <span class="toggler-line"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if (isset($navigation) && is_array($navigation)): ?>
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
                    <?php endif; ?>
                    <li class="nav-item ms-lg-2 d-flex auth-buttons">
                        <a href="giris.php" class="btn btn-outline-primary btn-sm me-2">Giriş Yap</a>
                        <a href="uyeol.php" class="btn btn-primary btn-sm">Üye Ol</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>