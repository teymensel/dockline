<?php
// Bu dosya config.php'deki base_path ayarına göre .htaccess dosyasını günceller.
// Kurulum veya taşıma sonrası bir kez çalıştırılmalıdır.

$configPath = __DIR__ . '/config.php';
$htaccessPath = __DIR__ . '/.htaccess';

if (!file_exists($configPath)) {
    die("config.php bulunamadı.");
}

$config = require $configPath;
$basePath = isset($config['base_path']) ? $config['base_path'] : '';

// Base path '/' ile bitmemeli
$basePath = rtrim($basePath, '/');

// .htaccess içeriği
$htaccessContent = <<<EOT
# Özel Hata Sayfaları
# config.php dosyasındaki base_path ayarına göre otomatik düzenlenmiştir.
ErrorDocument 403 $basePath/includes/403.php
ErrorDocument 404 $basePath/includes/404.php
ErrorDocument 500 $basePath/includes/503.php
ErrorDocument 503 $basePath/includes/503.php
ErrorDocument 451 $basePath/includes/451.php

# php -- BEGIN cPanel-generated handler, do not edit
# Set the “ea-php74” package as the default “PHP” programming language.
<IfModule mime_module>
  AddHandler application/x-httpd-ea-php74 .php .php7 .phtml
</IfModule>
# php -- END cPanel-generated handler, do not edit
EOT;

// Dosyayı yaz
if (file_put_contents($htaccessPath, $htaccessContent)) {
    echo ".htaccess dosyası başarıyla güncellendi.\n";
    echo "Base Path: " . ($basePath ? $basePath : '(root)') . "\n";
    echo "Hata sayfaları: $basePath/includes/404.php vb. olarak ayarlandı.\n";
} else {
    echo "HATA: .htaccess dosyası yazılamadı. Yazma izinlerini kontrol edin.\n";
}
?>