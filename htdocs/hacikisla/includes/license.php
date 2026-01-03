<?php
// Teymensel License Verification System

class LicenseVerifier {
    private $api_url = 'https://license.teymensel.com/api/verify.php';
    private $license_key;
    private $cache_file;
    private $cache_duration = 600; // Başarılı durum için 10 dakika
    private $error_cache_duration = 5; // Hatalı durum için 5 saniye

    public function __construct($license_key) {
        $this->license_key = $license_key;
        $this->cache_file = __DIR__ . '/../cache/license_status.json';
        
        // Cache dizinini oluştur
        if (!file_exists(dirname($this->cache_file))) {
            mkdir(dirname($this->cache_file), 0755, true);
        }
    }

    public function verify($force = false) {
        $cachedData = $this->getFromCache();
        
        // Zorlama yoksa ve önbellek mevcutsa
        if (!$force && $cachedData) {
            $lastCheck = isset($cachedData['last_check']) ? $cachedData['last_check'] : 0;
            $status = isset($cachedData['status']) ? $cachedData['status'] : 'error';
            
            // Hangi süreyi kullanacağımızı belirle
            $duration = ($status === 'success') ? $this->cache_duration : $this->error_cache_duration;
            
            // Eğer offline moddaysa (bağlantı hatası varsa) süreyi kısalt (örn: 60 saniye)
            if (isset($cachedData['is_offline']) && $cachedData['is_offline']) {
                $duration = 60;
            }
            
            // Süre dolmamışsa cache'i kullan
            if ((time() - $lastCheck) < $duration) {
                if ($status === 'success') {
                    return true;
                }
                return false; 
            }
        }

        // Süre dolmuş veya cache yok -> Yeniden kontrol et
        return $this->verifyRemote();
    }

    private function verifyRemote() {
        $domain = $_SERVER['HTTP_HOST'];
        $domain = preg_replace('/^www\./', '', $domain);

        $data = json_encode([
            "license_key" => $this->license_key,
            "domain" => $domain
        ]);

        $ch = curl_init($this->api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // Bağlantı zaman aşımı
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        $resultToCache = [
            'last_check' => time(),
            'last_check_formatted' => date('d.m.Y H:i:s'),
            'license_key_masked' => substr($this->license_key, 0, 5) . '*****',
            'domain' => $domain
        ];

        if ($curlError) {
            // Bağlantı hatası - Geçici olarak başarılı kabul et
            error_log("License API Error: " . $curlError);
            $resultToCache['status'] = 'success'; // Geçici başarı
            $resultToCache['is_offline'] = true; // Offline modu işareti
            $resultToCache['error_reason'] = 'Connection Error: ' . $curlError;
            $this->saveToCache($resultToCache);
            return true; // Kullanıcıyı engelleme
        }

        $result = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("License API JSON Error");
            // Fail open: Assume success if API returns garbage (temporary server issue)
            $resultToCache['status'] = 'success';
            $resultToCache['is_offline'] = true;
            $resultToCache['error_reason'] = 'Invalid JSON Response (Bypassed)';
            $this->saveToCache($resultToCache);
            return true;
        }

        // API sonucunu cache yapısına entegre et
        $resultToCache['status'] = $result['status'] ?? 'error';
        $resultToCache['message'] = $result['message'] ?? 'Unknown response';
        $resultToCache['data'] = $result['data'] ?? [];
        
        if (isset($result['status']) && $result['status'] !== 'success') {
             $resultToCache['error_reason'] = $result['message'] ?? 'License Validation Failed';
        }

        $this->saveToCache($resultToCache);

        if (isset($result['status']) && $result['status'] === 'success') {
            return true;
        }

        return false;
    }

    private function getFromCache() {
        if (!file_exists($this->cache_file)) {
            return null;
        }
        $content = file_get_contents($this->cache_file);
        return json_decode($content, true);
    }

    private function saveToCache($data) {
        file_put_contents($this->cache_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        @chmod($this->cache_file, 0666); // Ensure writable by all
    }
    
    public function getLicenseInfo() {
        return $this->getFromCache();
    }
}

// Config dosyasını yükle
if (!isset($config)) {
    $configPath = __DIR__ . '/../config.php';
    if (file_exists($configPath)) {
        $config = require $configPath;
    } else {
        die("Yapılandırma dosyası bulunamadı (license.php).");
    }
}

$licenseKey = $config['license_key'] ?? '';

if (empty($licenseKey)) {
    die("Lisans anahtarı yapılandırılmamış.");
}

// Eğer sadece sınıf tanımlamak isteniyorsa çalıştırma (AJAX check için)
if (!defined('LICENSE_CHECK_SKIP_EXECUTION')) {
    $verifier = new LicenseVerifier($licenseKey);

    // Lisans kontrolü
    if (!$verifier->verify()) {
        $info = $verifier->getLicenseInfo();
        $reason = $info['error_reason'] ?? $info['message'] ?? 'Bilinmeyen Hata';
        $lastCheck = $info['last_check_formatted'] ?? 'Hiç kontrol edilmedi';
        
        $basePath = $config['base_path'] ?? '';
        $checkUrl = rtrim($basePath, '/') . '/check_license_status.php';

        http_response_code(403);
        die('
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lisans Doğrulama Hatası</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: "Inter", sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .license-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }
        .card-header {
            background-color: #fee2e2;
            padding: 24px;
            text-align: center;
            border-bottom: 1px solid #fecaca;
        }
        .icon-box {
            background-color: #fef2f2;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }
        .icon-box svg {
            width: 32px;
            height: 32px;
            color: #ef4444;
        }
        h1 {
            color: #991b1b;
            font-size: 20px;
            font-weight: 600;
            margin: 0;
        }
        .card-body {
            padding: 32px 24px;
        }
        .message {
            text-align: center;
            margin-bottom: 24px;
            color: #4b5563;
            line-height: 1.5;
        }
        .details-box {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 16px;
            border: 1px solid #e5e7eb;
            font-size: 13px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #e5e7eb;
        }
        .detail-row:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .label {
            color: #6b7280;
            font-weight: 500;
        }
        .value {
            color: #111827;
            font-family: monospace;
            font-weight: 600;
        }
        .error-value {
            color: #dc2626;
        }
        .footer {
            text-align: center;
            margin-top: 24px;
            font-size: 12px;
            color: #9ca3af;
        }
        .btn {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #ef4444;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            margin-top: 20px;
            transition: background-color 0.2s;
        }
        .btn:hover {
            background-color: #dc2626;
        }
    </style>
</head>
<body>
    <div class="license-card">
        <div class="card-header">
            <div class="icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h1>Erişim Engellendi</h1>
        </div>
        <div class="card-body">
            <p class="message">
                Yazılım lisansı doğrulanamadı veya süresi dolmuş olabilir. Güvenlik nedeniyle sisteme erişim durdurulmuştur.
            </p>
            
            <div class="details-box">
                <div class="detail-row">
                    <span class="label">Alan Adı:</span>
                    <span class="value" id="domain">' . htmlspecialchars($_SERVER['HTTP_HOST']) . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">Son Kontrol:</span>
                    <span class="value" id="lastCheck">' . htmlspecialchars($lastCheck) . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">Hata Nedeni:</span>
                    <span class="value error-value" id="errorReason">' . htmlspecialchars($reason) . '</span>
                </div>
            </div>

            <a href="mailto:help@teymensel.com" class="btn">Destek Alın</a>
            
            <div class="footer">
                &copy; ' . date('Y') . ' Teymensel Yazılım Güvenlik Sistemleri<br>
                <a href="https://teymensel.com" target="_blank" style="color: inherit; text-decoration: none; font-weight: bold; margin-top: 5px; display: inline-block;">Powered by Teymensel</a>
            </div>
        </div>
    </div>
    <script>
        function checkStatus() {
            fetch("' . $checkUrl . '?t=" + new Date().getTime())
                .then(response => response.json())
                .then(data => {
                    if (data.status === "success") {
                        // Lisans düzeldi, sayfayı yenile
                        window.location.reload();
                    } else {
                        // Bilgileri güncelle
                        if (data.last_check) {
                            const date = new Date(data.last_check * 1000);
                            const formatted = new Intl.DateTimeFormat(\'tr-TR\', {
                                year: \'numeric\', month: \'2-digit\', day: \'2-digit\',
                                hour: \'2-digit\', minute: \'2-digit\', second: \'2-digit\',
                                timeZone: \'Europe/Istanbul\'
                            }).format(date);
                            document.getElementById("lastCheck").innerText = formatted;
                        } else if (data.last_check_formatted) {
                            document.getElementById("lastCheck").innerText = data.last_check_formatted;
                        }
                        if (data.error_reason) {
                            document.getElementById("errorReason").innerText = data.error_reason;
                        }
                    }
                })
                .catch(error => console.error("Error checking license:", error));
        }

        // Her 5 saniyede bir kontrol et
        setInterval(checkStatus, 5000);
    </script>
</body>
</html>
    ');
    }
}
?>