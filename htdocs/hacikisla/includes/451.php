<?php
// Veritabanı bağlantısını dahil et
require_once __DIR__ . '/../database.php';

// Temel ayarları al
$siteName = 'Hacıkışla Köyü Derneği';
$homeUrl = '/';

try {
    $siteQuery = $conn->query("SELECT * FROM site LIMIT 1");
    if ($siteQuery && $site = $siteQuery->fetch_assoc()) {
        $siteName = $site['title'] ?? $siteName;
        // Domain bilgisi 451 sayfasında mail için kullanılıyor
        $domain = $site['domain'] ?? $_SERVER['HTTP_HOST'];
    }
} catch (Exception $e) {
    // DB hatası olsa bile sayfa çalışsın
}

// Ana sayfa URL'si (Config'den base_path al, yoksa / kullan)
$homeUrl = isset($config['base_path']) ? $config['base_path'] : '/';
if (empty($homeUrl)) $homeUrl = '/';

header("HTTP/1.0 451 Unavailable For Legal Reasons");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>451 - Yasal Engel | <?php echo htmlspecialchars($siteName); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #7c3aed; /* Violet */
            --primary-dark: #6d28d9;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --bg-body: #f9fafb;
            --bg-card: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
            position: relative;
        }
        
        .background-blob {
            position: absolute;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.5;
        }
        
        .blob-1 {
            top: -10%;
            left: -10%;
            width: 50vw;
            height: 50vw;
            background-color: #ede9fe;
            border-radius: 50%;
        }
        
        .blob-2 {
            bottom: -10%;
            right: -10%;
            width: 50vw;
            height: 50vw;
            background-color: #ddd6fe;
            border-radius: 50%;
        }

        .container {
            text-align: center;
            max-width: 600px;
            width: 100%;
            background-color: var(--bg-card);
            border-radius: 24px;
            padding: 48px 32px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: relative;
            z-index: 1;
        }
        
        .illustration {
            margin-bottom: 32px;
            position: relative;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .error-code {
            font-size: 120px;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, var(--primary), #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            opacity: 0.2;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
            user-select: none;
        }
        
        .icon-451 {
            width: 100px;
            height: 100px;
            color: var(--primary);
        }
        
        h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text-main);
        }
        
        p {
            font-size: 16px;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 32px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary);
            color: white;
            padding: 14px 32px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(124, 58, 237, 0.2), 0 2px 4px -1px rgba(124, 58, 237, 0.1);
        }
        
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(124, 58, 237, 0.3), 0 4px 6px -2px rgba(124, 58, 237, 0.15);
        }
        
        .btn svg {
            margin-right: 8px;
            width: 20px;
            height: 20px;
        }
        
        .scale-animation {
            animation: balance 4s ease-in-out infinite;
            transform-origin: center bottom;
        }

        @keyframes balance {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-5deg); }
            75% { transform: rotate(5deg); }
        }
        
        @media (max-width: 640px) {
            .container {
                padding: 32px 20px;
            }
            .error-code {
                font-size: 80px;
            }
            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="background-blob blob-1"></div>
    <div class="background-blob blob-2"></div>

    <div class="container">
        <div class="illustration">
            <div class="error-code">451</div>
            <svg class="icon-451" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
            </svg>
        </div>
        
        <h1>Yasal Nedenlerle Erişilemiyor</h1>
        <p>
            Bu içerik, yasal bir talep veya düzenleme nedeniyle erişime kapatılmıştır. 
            Detaylı bilgi için yetkili mercilerle iletişime geçebilirsiniz.
        </p>
        
        <a href="<?php echo $homeUrl; ?>" class="btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            Ana Sayfaya Dön
        </a>
    </div>
</body>
</html>