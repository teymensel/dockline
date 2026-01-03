<?php
// Veritabanı bağlantısını dahil et
require 'database.php';
// Veritabanından verileri çek
$site = $conn->query("SELECT * FROM site LIMIT 1")->fetch_assoc();
$contact = $conn->query("SELECT * FROM contact LIMIT 1")->fetch_assoc();
$social_media = $conn->query("SELECT * FROM social_media")->fetch_all(MYSQLI_ASSOC);
$president = $conn->query("SELECT * FROM president LIMIT 1")->fetch_assoc();
$announcement = $conn->query("SELECT * FROM announcement LIMIT 1")->fetch_assoc();
$advertisement = $conn->query("SELECT * FROM advertisement LIMIT 1")->fetch_assoc();
$whatsapp = $conn->query("SELECT * FROM whatsapp LIMIT 1")->fetch_assoc();
$quick_links = $conn->query("SELECT * FROM quick_links")->fetch_all(MYSQLI_ASSOC);
$navigation = $conn->query("SELECT * FROM navigation")->fetch_all(MYSQLI_ASSOC);
$news = $conn->query("SELECT * FROM news ORDER BY date DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$events = $conn->query("SELECT * FROM events ORDER BY date ASC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$gallery = $conn->query("SELECT * FROM gallery")->fetch_all(MYSQLI_ASSOC);
$stats = $conn->query("SELECT * FROM stats")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="UTF-8">
    <meta name="description" content="<?php echo htmlspecialchars($site['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($site['keywords']); ?>">
    <meta name="author" content="<?php echo htmlspecialchars($site['author']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($site['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($site['description']); ?>">
    <meta property="og:image" content="/assets/images/og-image.jpg">
    <meta property="og:url" content="https://hacikisladernegi.org">
    <link rel="icon" href="<?php echo htmlspecialchars($site['favicon']); ?>" type="image/x-icon">
    <title><?php echo htmlspecialchars($site['title']); ?></title>
    
    <!-- Preload Critical Resources -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" as="style">
    
    <!-- CSS Libraries -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/Swiper/8.4.5/swiper-bundle.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
    :root {
        /* Enhanced color palette with semantic variables */
        --primary: #034f84;
        --primary-light: #0469b3;
        --primary-dark: #023a61;
        --secondary: #92a8d1;
        --secondary-light: #b3c2e0;
        --secondary-dark: #718dc2;
        --accent: #f7786b;
        --accent-light: #ff9286;
        --accent-dark: #e55d50;
        --success: #28a745;
        --warning: #ffc107;
        --danger: #dc3545;
        --info: #17a2b8;
        --text: #333;
        --text-light: #666;
        --text-lighter: #999;
        --light: #f8f9fa;
        --dark: #343a40;
        --white: #ffffff;
        /* Theme Colors - Light Mode */
        --bg-light: #ffffff;
        --text-light-mode: #333333;
        /* Theme Colors - Dark Mode */
        --bg-dark: #1a1a1a;
        --text-dark-mode: #ffffff;
        /* Advanced gradients */
        --gradient-primary: linear-gradient(135deg, var(--primary), var(--primary-light));
        --gradient-secondary: linear-gradient(135deg, var(--secondary), var(--secondary-light));
        --gradient-accent: linear-gradient(135deg, var(--accent), var(--accent-light));
        /* Shadows */
        --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
        --shadow-md: 0 4px 8px rgba(0,0,0,0.1);
        --shadow-lg: 0 8px 16px rgba(0,0,0,0.15);
        --shadow-xl: 0 12px 24px rgba(0,0,0,0.2);
        /* Transitions */
        --transition-fast: 150ms ease-in-out;
        --transition-normal: 300ms ease-in-out;
        --transition-slow: 500ms ease-in-out;
        /* Border Radius */
        --radius-sm: 4px;
        --radius-md: 8px;
        --radius-lg: 16px;
        --radius-xl: 24px;
        --radius-full: 9999px;
    }
    
    /* Modern CSS Reset */
    *, *::before, *::after {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    /* Improved Base Styles */
    body {
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        color: var(--text);
        line-height: 1.6;
        min-width: 320px;
        overflow-x: hidden;
        scroll-behavior: smooth;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        background-color: #f5f7fa;
    }
    
    /* Enhanced Typography */
    h1, h2, h3, h4, h5, h6 {
        line-height: 1.2;
        font-weight: 700;
        margin-bottom: 1rem;
        color: var(--primary-dark);
    }
    
    h1 { font-size: clamp(2rem, 5vw, 3.5rem); }
    h2 { font-size: clamp(1.8rem, 4vw, 3rem); }
    h3 { font-size: clamp(1.6rem, 3vw, 2.5rem); }
    h4 { font-size: clamp(1.4rem, 2.5vw, 2rem); }
    h5 { font-size: clamp(1.2rem, 2vw, 1.5rem); }
    h6 { font-size: clamp(1rem, 1.5vw, 1.25rem); }
    
    /* Enhanced Header Styles */
    .top-bar {
        background: var(--gradient-primary);
        color: var(--white);
        padding: 8px 0;
        font-size: 0.9em;
        position: relative;
        overflow: hidden;
    }
    
    .top-bar::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, transparent 0%, rgba(255,255,255,0.1) 50%, transparent 100%);
        animation: shimmer 2s infinite linear;
    }
    
    .main-header {
        background: var(--white);
        box-shadow: var(--shadow-md);
        position: sticky;
        top: 0;
        z-index: 1000;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        transition: var(--transition-normal);
    }
    
    .main-header.scrolled {
        background: rgba(255, 255, 255, 0.95);
        transform: translateY(-100%);
        animation: slideDown 0.5s forwards;
    }
    
    /* Enhanced Navigation */
    .navbar-brand {
        display: flex;
        align-items: center;
        gap: 15px;
        position: relative;
    }
    
    .brand-text {
        font-size: 1.5rem;
        font-weight: bold;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        transition: var(--transition-normal);
    }
    
    .nav-link {
        color: var(--primary);
        font-weight: 500;
        padding: 1rem 1.2rem;
        position: relative;
        transition: var(--transition-normal);
    }
    
    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        width: 0;
        height: 2px;
        background: var(--accent);
        transition: var(--transition-normal);
        transform: translateX(-50%);
    }
    
    .nav-link:hover::after {
        width: 100%;
    }
    
    /* Enhanced Layout Container */
    .layout-container {
        display: grid;
        grid-template-columns: minmax(280px, 1fr) minmax(auto, 3fr) minmax(280px, 1fr);
        gap: clamp(1rem, 2vw, 2rem);
        padding: clamp(1rem, 2vw, 2rem);
        max-width: 1600px;
        margin: 0 auto;
        min-height: calc(100vh - 200px);
    }
    
    /* Enhanced Side Panels */
    .side-panel {
        background: var(--white);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        box-shadow: var(--shadow-md);
        height: fit-content;
        transition: var(--transition-normal);
        border: 1px solid rgba(0,0,0,0.05);
        margin-bottom: 1.5rem;
    }
    
    .side-panel:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    /* Enhanced President Section */
    .president-section {
        background: var(--gradient-secondary);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    
    .president-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at center, transparent 0%, rgba(255,255,255,0.1) 100%);
        pointer-events: none;
    }
    
    .president-image {
        width: 120px;
        height: 120px;
        border-radius: var(--radius-full);
        margin-bottom: 1rem;
        border: 4px solid var(--white);
        box-shadow: var(--shadow-lg);
        object-fit: cover;
        transition: var(--transition-normal);
    }
    
    .president-image:hover {
        transform: scale(1.05);
        box-shadow: var(--shadow-xl);
    }
    
    /* Enhanced News Cards */
    .news-card {
        border: none;
        border-radius: var(--radius-lg);
        overflow: hidden;
        transition: var(--transition-normal);
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-md);
        height: 100%;
        position: relative;
        background: var(--white);
    }
    
    .news-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: var(--gradient-primary);
        opacity: 0;
        transition: var(--transition-normal);
        z-index: 1;
    }
    
    .news-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-xl);
    }
    
    .news-card:hover::before {
        opacity: 0.1;
    }
    
    .news-card img {
        width: 100%;
        height: 220px;
        object-fit: cover;
        transition: var(--transition-normal);
    }
    
    .news-card:hover img {
        transform: scale(1.05);
    }
    
    /* Enhanced Projects Carousel */
    .project-carousel {
        border-radius: var(--radius-lg);
        overflow: hidden;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
        position: relative;
    }
    
    .carousel-item {
        position: relative;
        overflow: hidden;
    }
    
    .carousel-item img {
        height: 450px;
        object-fit: cover;
        transition: transform 8s ease;
    }
    
    .carousel-item:hover img {
        transform: scale(1.1);
    }
    
    .carousel-caption {
        background: rgba(0,0,0,0.6);
        backdrop-filter: blur(5px);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        max-width: 80%;
        margin: 0 auto;
    }
    
    /* Enhanced Statistics */
    .stats-container {
        background: var(--gradient-primary);
        color: var(--white);
        padding: 2.5rem;
        border-radius: var(--radius-lg);
        margin: 2rem 0;
        position: relative;
        overflow: hidden;
    }
    
    .stats-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at center, rgba(255,255,255,0.1) 0%, transparent 70%);
    }
    
    .stat-item {
        text-align: center;
        padding: 1.5rem;
        position: relative;
    }
    
    .stat-item h3 {
        font-size: clamp(2rem, 4vw, 3rem);
        margin-bottom: 0.5rem;
        font-weight: 700;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        color: var(--white);
    }
    
    /* Enhanced Quick Links */
    .quick-action-btn {
        display: flex;
        align-items: center;
        padding: 1rem 1.5rem;
        background: var(--light);
        border-radius: var(--radius-md);
        margin-bottom: 1rem;
        color: var(--primary);
        text-decoration: none;
        transition: var(--transition-normal);
        position: relative;
        overflow: hidden;
    }
    
    .quick-action-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: var(--gradient-primary);
        opacity: 0;
        transition: var(--transition-normal);
        z-index: 1;
    }
    
    .quick-action-btn:hover {
        transform: translateX(10px);
        color: var(--white);
    }
    
    .quick-action-btn:hover::before {
        opacity: 1;
    }
    
    .quick-action-btn i {
        margin-right: 10px;
        position: relative;
        z-index: 2;
    }
    
    .quick-action-btn span {
        position: relative;
        z-index: 2;
    }
    
    /* Enhanced Footer */
    .footer {
        background: var(--dark);
        color: var(--white);
        padding: 4rem 0 2rem;
        margin-top: 3rem;
        position: relative;
        overflow: hidden;
    }
    
    .footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient-primary);
    }
    
    .footer h5 {
        margin-bottom: 1.5rem;
        font-weight: 600;
        position: relative;
        display: inline-block;
        color: var(--white);
    }
    
    .footer h5::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 40px;
        height: 2px;
        background: var(--accent);
    }
    
    .footer .social-links a {
        font-size: 1.5rem;
        margin-right: 1rem;
        transition: var(--transition-normal);
        display: inline-block;
    }
    
    .footer .social-links a:hover {
        color: var(--accent) !important;
        transform: translateY(-5px);
    }
    
    /* Enhanced Mobile Support */
    .mobile-support {
        display: none;
        background: var(--white);
        padding: 1.5rem;
        margin: 1rem 0;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
    }
    
    .mobile-quick-links {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        padding: 1rem 0;
    }
    
    /* Enhanced Animations */
    @keyframes slideDown {
        from { transform: translateY(-100%); }
        to { transform: translateY(0); }
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    /* Enhanced Utility Classes */
    .text-gradient-primary {
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }
    
    .text-gradient-secondary {
        background: var(--gradient-secondary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }
    
    .bg-gradient-primary { background: var(--gradient-primary) !important; }
    .bg-gradient-secondary { background: var(--gradient-secondary) !important; }
    .bg-gradient-accent { background: var(--gradient-accent) !important; }
    
    .shadow-hover {
        transition: var(--transition-normal);
    }
    
    .shadow-hover:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    /* Gallery Section */
    .gallery-container {
        position: relative;
        padding: 1rem 0;
    }
    
    .gallery-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255,255,255,0.9);
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 2;
        box-shadow: var(--shadow-md);
        transition: var(--transition-normal);
    }
    
    .gallery-nav:hover {
        background: var(--primary);
        color: white;
    }
    
    .gallery-prev { left: -20px; }
    .gallery-next { right: -20px; }
    
    .gallery-item {
        overflow: hidden;
        border-radius: var(--radius-md);
        cursor: pointer;
        position: relative;
    }
    
    .gallery-item img {
        transition: transform 0.3s ease;
        width: 100%;
        height: 180px;
        object-fit: cover;
    }
    
    .gallery-item:hover img {
        transform: scale(1.1);
    }
    
    /* Modal Gallery */
    .modal-gallery {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        z-index: 2000;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }
    
    .modal-content {
        max-width: 90%;
        max-height: 90%;
        object-fit: contain;
    }
    
    .modal-close {
        position: absolute;
        top: 20px;
        right: 20px;
        color: white;
        font-size: 30px;
        cursor: pointer;
        z-index: 2001;
    }
    
    /* WhatsApp Widget */
    .whatsapp-box {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1000;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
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
    
    .whatsapp-content {
        position: absolute;
        bottom: 80px;
        right: 0;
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
    
    /* Main Content Styling */
    .main-content {
        background: var(--white);
        border-radius: var(--radius-lg);
        padding: 2rem;
        box-shadow: var(--shadow-md);
    }
    
    .announcement-ticker {
        background: var(--light);
        padding: 0.75rem;
        border-radius: var(--radius-md);
        margin-bottom: 1.5rem;
        border-left: 4px solid var(--primary);
    }
    
    /* Enhanced Responsive Design */
    @media (max-width: 1400px) {
        .layout-container {
            grid-template-columns: minmax(240px, 1fr) minmax(auto, 2fr) minmax(240px, 1fr);
            gap: 1.5rem;
        }
        .president-image {
            width: 100px;
            height: 100px;
        }
    }
    
    @media (max-width: 1200px) {
        .layout-container {
            grid-template-columns: minmax(220px, 1fr) minmax(auto, 2fr) minmax(220px, 1fr);
            gap: 1rem;
            padding: 1rem;
        }
        .stats-container {
            padding: 2rem;
        }
        .carousel-item img {
            height: 400px;
        }
    }
    
    @media (max-width: 992px) {
        .layout-container {
            grid-template-columns: 1fr;
        }
        .side-panel {
            display: none;
        }
        .mobile-support {
            display: block;
            animation: fadeIn 0.5s ease-out;
        }
        .main-content {
            padding: 1.5rem;
        }
        .news-card {
            max-width: 600px;
            margin: 0 auto 1.5rem;
        }
        
        /* Show president section in mobile view */
        .mobile-president {
            display: block;
            margin-bottom: 2rem;
        }
    }

        @media (max-width: 768px) {
            body {
                font-size: 0.95rem;
            }
            .brand-text {
                font-size: 1.2rem;
            }
            .top-bar {
                padding: 5px 0;
            }
            .top-bar span {
                display: block;
                margin: 5px 0;
                text-align: center;
            }
            .navbar-collapse {
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(10px);
                padding: 1rem;
                border-radius: var(--radius-lg);
                margin-top: 1rem;
                box-shadow: var(--shadow-md);
                animation: slideDown 0.3s ease-out;
            }
            .nav-link {
                text-align: center;
                padding: 0.8rem;
            }
            .nav-link::after {
                bottom: 5px;
            }
            .president-section {
                padding: 1.5rem;
            }
            .president-image {
                width: 100px;
                height: 100px;
            }
            .carousel-item img {
                height: 300px;
            }
            .carousel-caption {
                padding: 1rem;
                max-width: 90%;
            }
            .stats-container {
                padding: 1.5rem;
            }
            .stat-item {
                padding: 1rem;
                margin-bottom: 1rem;
            }
            .footer {
                padding: 3rem 0 1.5rem;
                text-align: center;
            }
            .footer h5::after {
                left: 50%;
                transform: translateX(-50%);
            }
            .footer .social-links {
                justify-content: center;
                display: flex;
                margin-top: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .mobile-quick-links {
                grid-template-columns: 1fr;
            }
            .president-image {
                width: 90px;
                height: 90px;
            }
            .carousel-item img {
                height: 250px;
            }
            .carousel-caption {
                max-width: 95%;
                padding: 0.8rem;
            }
            .news-card img {
                height: 200px;
            }
            .gallery-item img {
                height: 150px;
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
        
        /* Custom Scrollbar */
::-webkit-scrollbar {
    width: 12px;
}

::-webkit-scrollbar-track {
    background: var(--light);
}

::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: var(--radius-full);
    border: 3px solid var(--light);
}

::-webkit-scrollbar-thumb:hover {
    background: var(--primary-dark);
}

    </style>
</head>
<body>
    <!-- Top Bar with Contact Info and Social Media -->
    <div class="top-bar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <span class="me-3"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($contact['phone']); ?></span>
                    <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($contact['email']); ?></span>
                </div>
                <div class="col-md-6 text-end">
                    <div class="d-inline-block me-3" id="live-clock"></div>
                    <?php foreach ($social_media as $social): ?>
                        <a href="<?php echo htmlspecialchars($social['url']); ?>" class="text-white me-2" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                            <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Header with Navigation -->
    <header class="main-header">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <img src="<?php echo htmlspecialchars($site['logo']); ?>" alt="Dernek Logo" height="60">
                    <span class="brand-text d-none d-sm-block"><?php echo htmlspecialchars($site['title']); ?></span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav ms-auto">
                        <?php foreach ($navigation as $nav): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo htmlspecialchars($nav['url']); ?>">
                                    <i class="<?php echo htmlspecialchars($nav['icon']); ?>"></i> <?php echo htmlspecialchars($nav['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    
    <!-- Main Layout Container -->
    <div class="layout-container">
        <!-- Left Sidebar -->
        <aside>
            <!-- President Section - Moved to sidebar -->
            <div class="president-section side-panel">
                <img src="<?php echo htmlspecialchars($president['image']); ?>" alt="Dernek Başkanı" class="president-image">
                <h5 class="mt-2 mb-1"><?php echo htmlspecialchars($president['name']); ?></h5>
                <p class="text-primary fw-bold mb-2 small"><?php echo htmlspecialchars($president['title']); ?></p>
                <p class="small mb-3">"<?php echo htmlspecialchars($president['message']); ?>"</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="#" class="btn btn-sm btn-outline-primary">Mesajın Tamamı</a>
                    <a href="iletisim.php" class="btn btn-sm btn-primary">İletişim</a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="quick-links side-panel">
                <h5>Hızlı Erişim</h5>
                <?php foreach ($quick_links as $link): ?>
                    <a href="<?php echo htmlspecialchars($link['url']); ?>" class="quick-action-btn">
                        <i class="<?php echo htmlspecialchars($link['icon']); ?>"></i> <?php echo htmlspecialchars($link['title']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>
        
        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Announcement Ticker -->
            <div class="announcement-ticker">
                <marquee behavior="scroll" direction="left">
                    <?php echo htmlspecialchars($announcement['message']); ?>
                </marquee>
            </div>
            
            <!-- Mobile President Section (visible only on mobile) -->
            <div class="president-section d-md-none mobile-president">
                <div class="row align-items-center">
                    <div class="col-4">
                        <img src="<?php echo htmlspecialchars($president['image']); ?>" alt="Dernek Başkanı" class="president-image">
                    </div>
                    <div class="col-8 text-start">
                        <h5 class="mb-1"><?php echo htmlspecialchars($president['name']); ?></h5>
                        <p class="text-primary fw-bold mb-1 small"><?php echo htmlspecialchars($president['title']); ?></p>
                        <div class="mt-2">
                            <a href="#" class="btn btn-sm btn-outline-primary me-1">Mesaj</a>
                            <a href="iletisim.php" class="btn btn-sm btn-primary">İletişim</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Section 
            <section class="stats-container">
                <div class="row">
                    <?php foreach ($stats as $stat): ?>
                        <div class="col-md-3 col-6">
                            <div class="stat-item">
                                <h3><?php echo htmlspecialchars($stat['value']); ?></h3>
                                <p><?php echo htmlspecialchars($stat['label']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            -->
 <!-- Projects Showcase -->
<section class="projects-section mt-4">
    <h4 class="mb-4">Köyümüz</h4>
    
    <?php
    // Sadece active durumu 2 olan galeri öğelerini filtrele
    $active_projects = array_filter($gallery, function($image) {
        return isset($image['active']) && $image['active'] == 2;
    });
    
    // Eğer hiç aktif proje yoksa mesaj göster
    if (empty($active_projects)): 
    ?>
        <div class="alert alert-info">
            Henüz gösterilecek proje bulunmamaktadır.
        </div>
    <?php else: ?>
    
    <div class="project-carousel">
        <div id="projectCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <?php 
                // Filtrelenmiş diziyi yeniden indeksle
                $active_projects = array_values($active_projects);
                
                foreach ($active_projects as $index => $image): 
                ?>
                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                        <img src="<?php echo htmlspecialchars($image['thumb']); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($image['title']); ?>">
                        <div class="carousel-caption">
                            <h5><?php echo htmlspecialchars($image['title']); ?></h5>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (count($active_projects) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#projectCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#projectCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>
</section>
            
            <!-- News Section -->
            <section class="news-section mt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0">Son Haberler</h4>
                    <a href="haberler.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-newspaper me-1"></i>Tüm Haberler
                    </a>
                </div>
                <div class="row">
                    <?php foreach ($news as $item): ?>
                        <div class="col-md-4">
                            <div class="news-card shadow-hover">
                                <img src="<?php echo htmlspecialchars($item['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-primary fw-bold"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($item['date']); ?></small>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($item['badge']); ?></span>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($item['description']); ?></p>
                                    <a href="haber-detay.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary mt-2">Devamını Oku</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            
            <!-- Events Calendar -->
            <section class="events-section mt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0">Yaklaşan Etkinlikler</h4>
                    <a href="etkinlikler.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-calendar-alt me-1"></i>Tüm Etkinlikler
                    </a>
                </div>
                <div class="row">
                    <?php foreach ($events as $event): ?>
                        <div class="col-md-4 mb-3">
                            <div class="event-card p-4 bg-light rounded-4 shadow-hover h-100 position-relative overflow-hidden">
                                <div class="event-category-badge position-absolute top-0 end-0 m-3">
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($event['category']); ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="date-badge bg-primary text-white rounded-3 p-2 me-3">
                                        <span class="d-block text-center fs-5"><?php echo date('d', strtotime($event['date'])); ?></span>
                                        <small class="d-block text-center text-uppercase"><?php echo date('M', strtotime($event['date'])); ?></small>
                                        <small class="d-block text-center"><?php echo date('Y', strtotime($event['date'])); ?></small>
                                    </div>
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($event['title']); ?></h5>
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($event['location']); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="event-description mb-3">
                                    <p class="small text-muted mb-2"><?php echo htmlspecialchars($event['description']); ?></p>
                                    <div class="event-details">
                                        <div class="mb-2">
                                            <i class="fas fa-clock me-2 text-primary"></i>
                                            <small><?php echo htmlspecialchars($event['time']); ?></small>
                                        </div>
                                        <div class="mb-2">
                                            <i class="fas fa-users me-2 text-primary"></i>
                                            <small>Katılımcı: <?php echo htmlspecialchars($event['participants']); ?></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <a href="etkinlik-detay.php?id=<?php echo $event['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-info-circle me-1"></i>Detaylar
                                    </a>
                                    <a href="etkinlik-katil.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-calendar-plus me-1"></i>Katıl
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            
            <!-- Enhanced Gallery Section -->
            <section class="gallery-section mt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Foto Galeri</h4>
                    <a href="galeri.php" class="btn btn-outline-primary">
                        <i class="fas fa-images"></i> Tüm Galeri
                    </a>
                </div>
                <div class="gallery-container">
                    <button class="gallery-nav gallery-prev">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="gallery-nav gallery-next">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <div class="row g-3 gallery-slider">
                        <?php foreach ($gallery as $index => $image): ?>
                            <div class="col-md-3 col-6 gallery-item" data-index="<?php echo $index; ?>">
                                <img src="<?php echo htmlspecialchars($image['thumb']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($image['title']); ?>" data-full="<?php echo htmlspecialchars($image['full']); ?>" data-title="<?php echo htmlspecialchars($image['title']); ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>
        
        <!-- Right Sidebar -->
        <aside>
            <!-- Advertisements -->
            <div class="ad-section side-panel">
                <h6 class="mb-3">Reklam Alanı</h6>
                <a href="<?php echo htmlspecialchars($advertisement['url']); ?>" target="_blank">
                    <img src="<?php echo htmlspecialchars($advertisement['image']); ?>" class="img-fluid rounded" alt="Reklam">
                </a>
            </div>
            
            <!-- Support Section -->
            <div class="support-section side-panel">
                <h5>Destek Ol</h5>
                <p class="small">Köyümüzün gelişimine katkıda bulunmak için:</p>
                <a href="bagis.php" class="btn btn-primary w-100 mb-2">
                    <i class="fas fa-heart"></i> Bağış Yap
                </a>
                <a href="uyeol.php" class="btn btn-outline-primary w-100 mb-2">
                    <i class="fas fa-user-plus"></i> Üye Ol
                </a>
                <a href="girisyap.php" class="btn btn-outline-primary w-100">
                    <i class="fas fa-sign-in-alt"></i> Giriş Yap
                </a>
            </div>
        </aside>
    </div>
    
    <!-- Modal Gallery -->
    <div class="modal-gallery" id="galleryModal">
        <span class="modal-close">&times;</span>
        <img src="" class="modal-content" id="modalImage">
    </div>
    
<!-- WhatsApp Widget -->
<?php if (isset($whatsapp) && !empty($whatsapp) && isset($whatsapp['active']) && $whatsapp['active'] == 1): ?>
<div class="whatsapp-box">
    <button class="whatsapp-trigger" id="whatsappTrigger">
        <i class="fab fa-whatsapp"></i>
    </button>
    <div class="whatsapp-content" id="whatsappContent">
        <div class="whatsapp-header">
            <div class="whatsapp-profile">
                <img src="<?php echo htmlspecialchars($whatsapp['profile_image'] ?? '/assets/images/profile.jpg'); ?>" alt="Dernek Profil">
                <div class="whatsapp-profile-info">
                    <h6 class="text-white"><?php echo htmlspecialchars($whatsapp['name'] ?? 'Dernek Yönetimi'); ?></h6>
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
            <a href="https://wa.me/<?php echo htmlspecialchars(str_replace(['+', ' ', '-'], '', $whatsapp['phone'] ?? '')); ?>?text=<?php echo urlencode($whatsapp['default_message'] ?? 'Merhaba, bilgi almak istiyorum.'); ?>" class="whatsapp-start-btn" target="_blank">
                <i class="fab fa-whatsapp me-2"></i> Sohbeti Başlat
            </a>
        </div>
    </div>
</div>
<?php endif; ?>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-3 mb-4">
                    <h5><?php echo htmlspecialchars($site['title']); ?></h5>
                    <p>1998'den beri köyümüzün gelişimi için çalışıyoruz.</p>
                    <div class="social-links mt-3">
                        <?php foreach ($social_media as $social): ?>
                            <a href="<?php echo htmlspecialchars($social['url']); ?>" class="text-white me-3" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                                <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <h5>Hızlı Bağlantılar</h5>
                    <ul class="list-unstyled">
                        <?php foreach ($navigation as $nav): ?>
                            <li><a href="<?php echo htmlspecialchars($nav['url']); ?>" class="text-white"><?php echo htmlspecialchars($nav['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h5>İletişim</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i> <?php echo htmlspecialchars($contact['address']); ?></li>
                        <li><i class="fas fa-phone me-2"></i> <?php echo htmlspecialchars($contact['phone']); ?></li>
                        <li><i class="fas fa-envelope me-2"></i> <?php echo htmlspecialchars($contact['email']); ?></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h5>Bülten</h5>
                    <p>Gelişmelerden haberdar olmak için bültenimize abone olun.</p>
                    <form class="mt-3">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="E-posta adresiniz" aria-label="E-posta adresiniz">
                            <button class="btn btn-primary" type="submit">Abone Ol</button>
                        </div>
                    </form>
                </div>
            </div>
            <hr class="mt-4 mb-4">
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0"><?php echo htmlspecialchars($site['copyright']); ?></p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="https://teymensel.com" class="text-white">TeymenselDKS V1.1</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({
                duration: 800,
                once: true
            });
            
            // Live Clock
            function updateClock() {
                const now = new Date();
                const options = { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                };
                document.getElementById('live-clock').textContent = now.toLocaleDateString('tr-TR', options);
            }
            updateClock();
            setInterval(updateClock, 60000);
            
            // Gallery Slider
            let currentSlide = 0;
            const slides = document.querySelectorAll('.gallery-item');
            const slideCount = slides.length;
            const slidesPerView = window.innerWidth < 768 ? 2 : 4;
            
            function showSlide(index) {
                slides.forEach((slide, i) => {
                    if (i >= index && i < index + slidesPerView) {
                        slide.style.display = 'block';
                    } else {
                        slide.style.display = 'none';
                    }
                });
            }
            
            document.querySelector('.gallery-prev').addEventListener('click', () => {
                currentSlide = Math.max(0, currentSlide - 1);
                showSlide(currentSlide);
            });
            
            document.querySelector('.gallery-next').addEventListener('click', () => {
                currentSlide = Math.min(slideCount - slidesPerView, currentSlide + 1);
                showSlide(currentSlide);
            });
            
            // Initialize gallery
            showSlide(0);
            
            // Modal Gallery
            const modal = document.getElementById('galleryModal');
            const modalImg = document.getElementById('modalImage');
            const closeModal = document.querySelector('.modal-close');
            
            // Open modal when clicking on gallery images
            document.querySelectorAll('.gallery-item img').forEach(img => {
                img.addEventListener('click', function() {
                    modal.style.display = 'flex';
                    modalImg.src = this.getAttribute('data-full');
                    modalImg.alt = this.getAttribute('data-title');
                });
            });
            
            // Close modal when clicking on X
            closeModal.addEventListener('click', function() {
                modal.style.display = 'none';
            });
            
            // Close modal when clicking outside the image
            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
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
            
            // Scroll Header Effect
            const header = document.querySelector('.main-header');
            let lastScrollTop = 0;
            
            window.addEventListener('scroll', function() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                
                if (scrollTop > 100) {
                    if (scrollTop > lastScrollTop) {
                        header.classList.remove('scrolled');
                    } else {
                        header.classList.add('scrolled');
                    }
                } else {
                    header.classList.remove('scrolled');
                }
                
                lastScrollTop = scrollTop;
            });
            
            // Lazy Loading
            const lazyImages = document.querySelectorAll('img[data-src]');
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        observer.unobserve(img);
                    }
                });
            });
            
            lazyImages.forEach(img => imageObserver.observe(img));
            
            // Performance Monitoring
            window.addEventListener('load', () => {
                if (window.performance) {
                    const timing = window.performance.timing;
                    const loadTime = timing.loadEventEnd - timing.navigationStart;
                    console.log(`Page load time: ${loadTime}ms`);
                }
            });
        });
    </script>
</body>
</html>