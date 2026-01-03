<?php
/**
 * Dockline System Health Check Cron Job
 * Sistem durumunu kontrol eder ve raporlar
 * Kullanım: php C:\dockline\htdocs\cron\system_check.php
 */

$logFile = __DIR__ . '/system_check.log';

function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    echo $logMessage;
}

writeLog("🔍 System Health Check Started");

try {
    $healthReport = [
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'server_load' => function_exists('sys_getloadavg') ? sys_getloadavg()[0] : 'N/A',
        'memory_usage' => memory_get_usage(true),
        'peak_memory' => memory_get_peak_usage(true),
        'disk_space' => disk_free_space('.'),
        'disk_total' => disk_total_space('.'),
        'checks' => []
    ];
    
    // 1. PHP Extensions kontrolü
    $requiredExtensions = ['mysqli', 'curl', 'gd', 'mbstring', 'zip'];
    foreach ($requiredExtensions as $ext) {
        $loaded = extension_loaded($ext);
        $healthReport['checks'][] = [
            'type' => 'php_extension',
            'name' => $ext,
            'status' => $loaded ? 'OK' : 'MISSING',
            'critical' => in_array($ext, ['mysqli', 'curl'])
        ];
        writeLog(($loaded ? "✅" : "❌") . " PHP Extension {$ext}: " . ($loaded ? "Yüklü" : "EKSİK"));
    }
    
    // 2. Disk alanı kontrolü
    $diskFreeGB = round($healthReport['disk_space'] / 1024 / 1024 / 1024, 2);
    $diskTotalGB = round($healthReport['disk_total'] / 1024 / 1024 / 1024, 2);
    $diskUsagePercent = round((1 - ($healthReport['disk_space'] / $healthReport['disk_total'])) * 100, 2);
    
    writeLog("💽 Disk Alanı: {$diskFreeGB}GB boş / {$diskTotalGB}GB toplam (%{$diskUsagePercent} kullanımda)");
    
    if ($diskUsagePercent > 90) {
        writeLog("⚠️ UYARI: Disk kullanımı %90'ın üzerinde!");
        $healthReport['checks'][] = [
            'type' => 'disk_space',
            'status' => 'WARNING',
            'message' => "Disk usage is {$diskUsagePercent}%",
            'critical' => true
        ];
    } else {
        $healthReport['checks'][] = [
            'type' => 'disk_space', 
            'status' => 'OK',
            'usage_percent' => $diskUsagePercent
        ];
    }
    
    // 3. Memory kullanımı
    $memoryMB = round($healthReport['memory_usage'] / 1024 / 1024, 2);
    $peakMemoryMB = round($healthReport['peak_memory'] / 1024 / 1024, 2);
    writeLog("🧠 Bellek Kullanımı: {$memoryMB}MB (Peak: {$peakMemoryMB}MB)");
    
    // 4. Apache durumu kontrol
    $apacheRunning = false;
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $processes = shell_exec('tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL');
        $apacheRunning = (strpos($processes, 'httpd.exe') !== false);
    }
    
    writeLog(($apacheRunning ? "✅" : "❌") . " Apache Status: " . ($apacheRunning ? "Çalışıyor" : "Durdu"));
    $healthReport['checks'][] = [
        'type' => 'apache',
        'status' => $apacheRunning ? 'RUNNING' : 'STOPPED',
        'critical' => true
    ];
    
    // 5. MySQL durumu kontrol
    $mysqlRunning = false;
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $processes = shell_exec('tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL');
        $mysqlRunning = (strpos($processes, 'mysqld.exe') !== false);
    }
    
    writeLog(($mysqlRunning ? "✅" : "❌") . " MySQL Status: " . ($mysqlRunning ? "Çalışıyor" : "Durdu"));
    $healthReport['checks'][] = [
        'type' => 'mysql',
        'status' => $mysqlRunning ? 'RUNNING' : 'STOPPED',
        'critical' => true
    ];
    
    // 6. Log dosyaları boyut kontrolü
    $logDirs = [
        'C:\dockline\apache\logs',
        'C:\dockline\mysql\data'
    ];
    
    foreach ($logDirs as $logDir) {
        if (is_dir($logDir)) {
            $totalSize = 0;
            $files = glob($logDir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    $totalSize += filesize($file);
                }
            }
            $sizeMB = round($totalSize / 1024 / 1024, 2);
            writeLog("📁 {$logDir}: {$sizeMB}MB");
            
            if ($sizeMB > 100) {
                writeLog("⚠️ UYARI: Log dizini {$logDir} çok büyük ({$sizeMB}MB)");
                $healthReport['checks'][] = [
                    'type' => 'log_size',
                    'path' => $logDir,
                    'size_mb' => $sizeMB,
                    'status' => 'WARNING'
                ];
            }
        }
    }
    
    // 7. Critical dosyalar varlık kontrolü
    $criticalFiles = [
        'C:\dockline\apache\bin\httpd.exe',
        'C:\dockline\mysql\bin\mysqld.exe',
        'C:\dockline\php\php.exe'
    ];
    
    foreach ($criticalFiles as $file) {
        $exists = file_exists($file);
        writeLog(($exists ? "✅" : "❌") . " Critical File: " . basename($file) . " " . ($exists ? "Mevcut" : "EKSİK"));
        if (!$exists) {
            $healthReport['checks'][] = [
                'type' => 'critical_file',
                'file' => $file,
                'status' => 'MISSING',
                'critical' => true
            ];
        }
    }
    
    // 8. Port kontrolleri
    $ports = [
        80 => 'Apache HTTP',
        443 => 'Apache HTTPS', 
        3306 => 'MySQL',
        21 => 'FTP'
    ];
    
    foreach ($ports as $port => $service) {
        $connection = @fsockopen('localhost', $port, $errno, $errstr, 1);
        $isOpen = ($connection !== false);
        if ($connection) fclose($connection);
        
        writeLog(($isOpen ? "✅" : "❌") . " Port {$port} ({$service}): " . ($isOpen ? "Açık" : "Kapalı"));
        $healthReport['checks'][] = [
            'type' => 'port',
            'port' => $port,
            'service' => $service,
            'status' => $isOpen ? 'OPEN' : 'CLOSED'
        ];
    }
    
    // Raporu kaydet
    file_put_contents(__DIR__ . '/system_health.json', json_encode($healthReport, JSON_PRETTY_PRINT));
    
    // Genel sağlık durumu
    $criticalErrors = array_filter($healthReport['checks'], function($check) {
        return isset($check['critical']) && $check['critical'] && 
               in_array($check['status'], ['MISSING', 'STOPPED', 'WARNING']);
    });
    
    if (empty($criticalErrors)) {
        writeLog("✅ Sistem Durumu: SAĞLIKLI - Tüm kritik kontrollerden geçti");
    } else {
        writeLog("⚠️ Sistem Durumu: SORUNLU - " . count($criticalErrors) . " kritik sorun bulundu");
        foreach ($criticalErrors as $error) {
            writeLog("   • " . $error['type'] . ": " . $error['status']);
        }
    }
    
    writeLog("✅ System Health Check Completed");
    
} catch (Exception $e) {
    writeLog("❌ HATA: " . $e->getMessage());
    writeLog("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

writeLog("📝 Health check finished at " . date('Y-m-d H:i:s'));
exit(0);
?>