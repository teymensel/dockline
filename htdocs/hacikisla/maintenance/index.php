<?php
// Bakım bitiş zamanı (Yıl, Ay, Gün, Saat, Dakika, Saniye)
$start_time = strtotime("2025-02-04 01:30:00");
$end_time = strtotime("2025-02-05 23:30:00");
$current_time = time();

// Eğer bakım bitmişse ana siteye yönlendir
if ($current_time > $end_time) {
    header("Location: /"); // Ana sayfaya yönlendirme
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Bakımda</title>
    <style>
        body {
            background-color: #0f172a;
            color: #f1f5f9;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            text-align: center;
        }
        .container {
            max-width: 600px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
            animation: fadeIn 1.5s ease-in-out;
        }
        h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        p {
            font-size: 18px;
            margin-bottom: 20px;
        }
        .countdown {
            font-size: 24px;
            font-weight: bold;
            color: #38bdf8;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Bakım Modu Aktif</h1>
        <p>Sitemiz şu anda bakımda. Tahmini açılış süresi:</p>
        <div id="countdown" class="countdown"></div>
        <p>Lütfen daha sonra tekrar kontrol edin.</p>
    </div>

    <script>
        function countdownTimer() {
            const endTime = new Date(2025, 1, 5, 23, 30, 0).getTime();
            const interval = setInterval(() => {
                const now = new Date().getTime();
                const remaining = endTime - now;
                if (remaining <= 0) {
                    clearInterval(interval);
                    location.reload(); // Otomatik yenileme
                }
                const days = Math.floor(remaining / (1000 * 60 * 60 * 24));
                const hours = Math.floor((remaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((remaining % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((remaining % (1000 * 60)) / 1000);
                document.getElementById("countdown").innerHTML = `${days}g ${hours}s ${minutes}d ${seconds}s`;
            }, 1000);
        }
        countdownTimer();
    </script>
</body>
</html>
