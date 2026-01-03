<?php
// Session başlat
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Ana dizine çıkıp config ve database'i al
$config = require __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';

// Base Path
$basePath = isset($config['base_path']) ? $config['base_path'] : '';
$dashboardPath = $basePath . '/dashboard';

// Güvenli veri çekme fonksiyonu (Ana dizindeki ile aynı)
if (!function_exists('fetchData')) {
    function fetchData($conn, $query, $fetchAll = false) {
        try {
            $result = $conn->query($query);
            if (!$result) {
                return $fetchAll ? [] : null;
            }
            if ($fetchAll) {
                return $result->fetch_all(MYSQLI_ASSOC);
            } else {
                return $result->fetch_assoc();
            }
        } catch (Exception $e) {
            return false;
        }
    }
}

// Kullanıcı Kontrolü
// Şimdilik oturum açık değilse login'e yönlendir
// if (!isset($_SESSION['user_id'])) {
//     header("Location: " . $basePath . "/giris.php");
//     exit;
// }

// Dummy User (Login sistemi tam oturana kadar)
$user = [
    'id' => 1,
    'name' => 'Ahmet Yılmaz',
    'role' => 'Üye',
    'email' => 'ahmet@example.com',
    'avatar' => $basePath . '/assets/images/placeholder.jpg',
    'joined_at' => '2024-01-15'
];

// Eğer session varsa gerçek kullanıcıyı çek
if (isset($_SESSION['user_id'])) {
    // $user = fetchData($conn, "SELECT * FROM users WHERE id = " . intval($_SESSION['user_id']));
}
?>