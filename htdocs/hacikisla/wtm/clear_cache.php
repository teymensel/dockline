<?php
// clear_cache.php

// Oturumu başlat
session_start();

// Veritabanı bağlantısını dahil et
include('../database.php');

// Yalnızca yetkili kullanıcılar erişebilsin
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

// Önbellek dizini
$cacheDir = __DIR__ . '../cache/';

// JSON yanıtı hazırla
header('Content-Type: application/json');

// Önbellek dizini var mı kontrol et
if (!is_dir($cacheDir)) {
    echo json_encode(['success' => false, 'message' => 'Önbellek dizini bulunamadı.']);
    exit;
}

// Önbellek dosyalarını sil
$deletedFiles = 0;
$files = glob($cacheDir . '*'); // Tüm dosyaları al

foreach ($files as $file) {
    if (is_file($file)) {
        unlink($file); // Dosyayı sil
        $deletedFiles++;
    }
}

// Veritabanı önbellek tablosunu temizle (eğer varsa)
$conn->query("TRUNCATE TABLE cache");

// Sonucu döndür
echo json_encode([
    'success' => true,
    'message' => "Önbellek başarıyla temizlendi. Silinen dosya sayısı: $deletedFiles",
    'deleted_files' => $deletedFiles
]);

// Veritabanı bağlantısını kapat
$conn->close();
?>