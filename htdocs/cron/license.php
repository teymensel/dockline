<?php
/**
 * Dockline License Check Cron Job
 * Bu dosya örnek bir license kontrol cron job'udur
 * Kullanım: php C:\dockline\htdocs\cron\license.php
 */

// Log dosyası
$logFile = __DIR__ . '/license_check.log';

// Log fonksiyonu
function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    echo $logMessage;
}

writeLog("🔍 License Check Cron Job Started");

try {
    // Örnek license kontrol işlemleri
    $currentTime = time();
    $licenseExpiryTime = strtotime('2025-12-31 23:59:59');
    
    if ($currentTime < $licenseExpiryTime) {
        $daysRemaining = ceil(($licenseExpiryTime - $currentTime) / (24 * 60 * 60));
        writeLog("✅ License geçerli - {$daysRemaining} gün kaldı");
        
        // License durumunu kaydet
        $licenseStatus = [
            'status' => 'valid',
            'expires_at' => date('Y-m-d H:i:s', $licenseExpiryTime),
            'days_remaining' => $daysRemaining,
            'last_check' => date('Y-m-d H:i:s'),
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? 'localhost'
        ];
        
        file_put_contents(__DIR__ . '/license_status.json', json_encode($licenseStatus, JSON_PRETTY_PRINT));
        
    } else {
        writeLog("❌ License süresi doldu!");
        
        // Expired license
        $licenseStatus = [
            'status' => 'expired',
            'expires_at' => date('Y-m-d H:i:s', $licenseExpiryTime),
            'days_remaining' => 0,
            'last_check' => date('Y-m-d H:i:s'),
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? 'localhost'
        ];
        
        file_put_contents(__DIR__ . '/license_status.json', json_encode($licenseStatus, JSON_PRETTY_PRINT));
    }
    
    // Sistem bilgileri kontrolü
    $systemInfo = [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? '',
        'memory_usage' => memory_get_usage(true),
        'peak_memory' => memory_get_peak_usage(true)
    ];
    
    writeLog("📊 PHP Version: " . $systemInfo['php_version']);
    writeLog("💾 Memory Usage: " . round($systemInfo['memory_usage'] / 1024 / 1024, 2) . " MB");
    
    // Veritabanı bağlantısı test et (opsiyonel)
    if (extension_loaded('mysqli')) {
        try {
            $mysqli = new mysqli('localhost', 'root', '', 'test');
            if ($mysqli->connect_error) {
                writeLog("❌ MySQL bağlantı hatası: " . $mysqli->connect_error);
            } else {
                writeLog("✅ MySQL bağlantısı başarılı");
                $mysqli->close();
            }
        } catch (Exception $e) {
            writeLog("❌ MySQL test hatası: " . $e->getMessage());
        }
    }
    
    writeLog("✅ License Check Cron Job Completed Successfully");
    
} catch (Exception $e) {
    writeLog("❌ HATA: " . $e->getMessage());
    writeLog("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

writeLog("📝 Cron job finished at " . date('Y-m-d H:i:s'));
exit(0);
?>