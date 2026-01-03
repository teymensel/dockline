<?php
// Lisans kontrolünü tetikleyen Cron Dosyası
// Bu dosya sunucu tarafında cron job olarak ayarlanmalıdır (örn: * * * * * php /path/to/crons/cron.php)

// Başlangıç zamanı
$startTime = microtime(true);
date_default_timezone_set('UTC'); // Loglamayı her zaman UTC yap
$logDetails = [
    'timestamp' => date('Y-m-d H:i:s'),
    'actions' => [],
    'server_ip' => gethostbyname(gethostname()),
    'domain' => $_SERVER['HTTP_HOST'] ?? 'CLI/Unknown',
    'status' => 'pending',
    'duration' => 0
];

// Yapılandırma dosyasını yükle
$configPath = __DIR__ . '/../config.php';
if (!file_exists($configPath)) {
    $logDetails['status'] = 'error';
    $logDetails['actions'][] = "HATA: Yapılandırma dosyası bulunamadı ($configPath).";
    saveLog($logDetails);
    die("Yapılandırma dosyası bulunamadı.");
}
$config = require $configPath;
$logDetails['actions'][] = "Yapılandırma dosyası yüklendi.";

// Cache dosyasını sil (Zorla yenileme)
$cacheFile = __DIR__ . '/../cache/license_status.json';
if (file_exists($cacheFile)) {
    if(unlink($cacheFile)) {
        $logDetails['actions'][] = "Eski lisans önbelleği temizlendi.";
        echo "Önbellek temizlendi.\n";
    } else {
        $logDetails['actions'][] = "UYARI: Lisans önbelleği silinemedi.";
    }
}

echo "Lisans kontrol ediliyor...\n";
$logDetails['actions'][] = "Lisans kontrolü başlatılıyor...";

// Output buffering ile olası HTML çıktısını yakala (hata sayfası)
ob_start();
// includes/license.php dosyasını dahil et
// Bu dosya veritabanı bağlantısı veya config üzerinden çalışır
require __DIR__ . '/../includes/license.php';
$output = ob_get_clean();

// Çıktıyı analiz et
if (strpos($output, 'Erişim Engellendi') !== false || http_response_code() == 403) {
    echo "HATA: Lisans doğrulanamadı!\n";
    $logDetails['status'] = 'error';
    $logDetails['actions'][] = "HATA: Lisans doğrulanamadı. Sunucu yanıtı: " . substr(strip_tags($output), 0, 100);
} else {
    echo "BAŞARILI: Lisans aktif ve önbelleklendi.\n";
    $logDetails['status'] = 'success';
    $logDetails['actions'][] = "BAŞARILI: Lisans kontrolü tamamlandı ve aktif.";
}

// Bitiş
$endTime = microtime(true);
$logDetails['duration'] = round($endTime - $startTime, 4);

// Logu kaydet
saveLog($logDetails);

function saveLog($data) {
    $logFile = __DIR__ . '/../cache/cron_system_log.json';
    // JSON olarak kaydet (Son çalışma durumu)
    file_put_contents($logFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    
    // Ayrıca veritabanı veya metin dosyasına append edilebilir, şimdilik sadece son durumu tutuyoruz.
}
?>
