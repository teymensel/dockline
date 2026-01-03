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
    }
} catch (Exception $e) {
    // DB hatası olsa bile sayfa çalışsın
}

// Ana sayfa URL'si (Config'den base_path al, yoksa / kullan)
$homeUrl = isset($config['base_path']) ? $config['base_path'] : '/';
if (empty($homeUrl)) $homeUrl = '/';

header("HTTP/1.0 503 Service Unavailable");
header("Retry-After: 3600");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 - Hizmet Kullanılamıyor | <?php echo htmlspecialchars($siteName); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #06b6d4; /* Teal/Cyan */
            --primary-dark: #0891b2;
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
            background-color: #cffafe;
            border-radius: 50%;
        }
        
        .blob-2 {
            bottom: -10%;
            right: -10%;
            width: 50vw;
            height: 50vw;
            background-color: #ccfbf1;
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
            background: linear-gradient(135deg, var(--primary), #22d3ee);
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
        
        .icon-503 {
            width: 100px;
            height: 100px;
            color: var(--primary);
            animation: spin-slow 10s linear infinite;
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
            box-shadow: 0 4px 6px -1px rgba(6, 182, 212, 0.2), 0 2px 4px -1px rgba(6, 182, 212, 0.1);
            cursor: pointer;
            border: none;
        }
        
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(6, 182, 212, 0.3), 0 4px 6px -2px rgba(6, 182, 212, 0.15);
        }
        
        .btn svg {
            margin-right: 8px;
            width: 20px;
            height: 20px;
        }
        
        .countdown-wrapper {
            margin-top: 24px;
            font-size: 14px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .countdown-timer {
            font-weight: 600;
            color: var(--primary);
            background-color: #cffafe;
            padding: 2px 8px;
            border-radius: 6px;
        }

        @keyframes spin-slow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
            <div class="error-code">503</div>
            <svg class="icon-503" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        
        <h1>Hizmet Kullanılamıyor</h1>
        <p>
            Sunucumuz şu anda bakımda veya aşırı yoğunluk nedeniyle geçici olarak hizmet veremiyor. 
            Lütfen birkaç dakika sonra tekrar deneyiniz.
        </p>
        
        <button onclick="window.location.reload()" class="btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Sayfayı Yenile
        </button>
        
        <div class="countdown-wrapper">
            <span class="countdown-timer" id="countdown">60</span> saniye içinde sayfa otomatik yenilenecek
        </div>
    </div>

    <script>
        let seconds = 60;
        const countdownElement = document.getElementById('countdown');
        
        const interval = setInterval(() => {
            seconds--;
            countdownElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.reload();
            }
        }, 1000);
    </script>
</body>
</html>