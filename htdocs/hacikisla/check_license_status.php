<?php
// AJAX License Status Checker
// Bu dosya, lisans hata sayfasında JS tarafından periyodik olarak çağrılır.

date_default_timezone_set('Europe/Istanbul');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Yapılandırma dosyasını yükle
$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Config file not found']);
    exit;
}
$config = require $configPath;

// Lisans sınıfını dahil et (Otomatik çalıştırmayı engelle)
define('LICENSE_CHECK_SKIP_EXECUTION', true);
require_once __DIR__ . '/includes/license.php';

$licenseKey = $config['license_key'] ?? '';

if (empty($licenseKey)) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'License key missing']);
    exit;
}

$verifier = new LicenseVerifier($licenseKey);

// Lisans durumunu kontrol et (force=false, çünkü JS sık çağırırsa cache kullanılmalı, ama cache süresi hata durumunda 5sn olduğu için hızlı güncellenir)
$verifier->verify();

// Güncel bilgileri al
$info = $verifier->getLicenseInfo();

header('Content-Type: application/json');
echo json_encode($info);
?>