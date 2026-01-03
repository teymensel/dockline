<?php
require_once 'config.php';
require_once '../database.php';

// Loglama için tabloyu oluştur
$conn->query("CREATE TABLE IF NOT EXISTS cron_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    run_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50),
    message TEXT
)");

// JSON dosyası için yol
$json_file = '.database.local';

// İşlemi başlat
$status = 'success';
$message = 'Cron job executed successfully.';
$run_time = date('Y-m-d H:i:s');

try {
    // Veritabanına log kaydı ekle
    $stmt = $conn->prepare("INSERT INTO cron_logs (status, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $status, $message);
    $stmt->execute();
    $stmt->close();
    
    // JSON dosyasına son çalışma zamanını yaz
    $data = ['last_run' => $run_time];
    file_put_contents($json_file, json_encode($data));
    
} catch (Exception $e) {
    $status = 'error';
    $message = 'Cron job failed: ' . $e->getMessage();
    
    // Hata durumunda da logla
    $stmt = $conn->prepare("INSERT INTO cron_logs (status, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $status, $message);
    $stmt->execute();
    $stmt->close();
}

// Çıktı
echo "Cron job status: $status - $message";
?>