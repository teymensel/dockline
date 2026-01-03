<?php
// Yapılandırma dosyasını yükle
$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    die("Yapılandırma dosyası bulunamadı.");
}
$config = require $configPath;

// Hata raporlama ayarları
if (isset($config['debug_mode']) && $config['debug_mode'] == 1) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Lisans kontrolü
require_once __DIR__ . '/includes/license.php';

// Veritabanı bilgileri
$host = $config['db_host'];
$username = $config['db_user'];
$password = $config['db_pass'];
$dbname = $config['db_name'];

// Bağlantıyı oluştur
$conn = new mysqli($host, $username, $password, $dbname);

// Bağlantı hatası kontrolü
if ($conn->connect_error) {
    if (isset($config['debug_mode']) && $config['debug_mode'] == 1) {
        die("Bağlantı hatası: " . $conn->connect_error);
    } else {
        die("Veritabanı bağlantı hatası.");
    }
}

// UTF-8 karakter setini ayarla
if (!$conn->set_charset("utf8mb4")) {
    if (isset($config['debug_mode']) && $config['debug_mode'] == 1) {
        die("Karakter seti ayarlanamadı: " . $conn->error);
    } else {
        die("Sistem hatası.");
    }
}
?>
