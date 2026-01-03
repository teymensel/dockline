<?php
// Sistem Konfigürasyonu
return [
    // Lisans Bilgileri
    'license_key'   => '23F9F-0F7DA-044BD-954BF', // Lisans Anahtarı
    'version'       => '1.0.0', // Sistem Sürümü

    // Veritabanı Bilgileri
    'db_host'       => 'localhost',
    'db_user'       => 'root',
    'db_pass'       => '',
    'db_name'       => 'hacikisla_bambaska',

    // Sistem Ayarları
    'debug_mode'    => 1, // 0: Kapalı, 1: Açık (Hata gösterimi)

    // Dizin Ayarları
    // Alt klasörde çalışıyorsa başına '/' koyarak yazın (örn: '/hacikisla').
    // Ana dizinde çalışıyorsa boş bırakın veya '/' yazın.
    'base_path'     => '/hacikisla',
];

// Dosya koruma
if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
    exit('Erişim engellendi.');
}
?>
