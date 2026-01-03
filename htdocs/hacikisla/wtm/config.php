<?php
// Root konfigürasyon
if (!isset($rootConfig) && file_exists(__DIR__ . '/../config.php')) {
    $rootConfig = require __DIR__ . '/../config.php';
}
if (!isset($basePath) && isset($rootConfig)) {
    $basePath = $rootConfig['base_path'] ?? '';
}

// Site bilgilerini çek (Veritabanı bağlantısı varsa)
if (isset($conn) && !isset($site)) {
    $site_query = "SELECT * FROM site LIMIT 1";
    $site_result = $conn->query($site_query);
    if ($site_result) {
        $site = $site_result->fetch_assoc();
    }
}

// Rol isimlendirme fonksiyonu
if (!function_exists('getRoleName')) {
    function getRoleName($role) {
        switch($role) {
            case 'system_admin': return 'Yönetici';
            case 'admin': return 'Yönetici';
            case 'staff': return 'Personel';
            default: return $role;
        }
    }
}

// Güvenlik Loglama Fonksiyonu
if (!function_exists('logSecurity')) {
    function logSecurity($conn, $username, $action, $details = '', $status = 'success') {
        // Tablo var mı kontrol et
        try {
            $conn->query("CREATE TABLE IF NOT EXISTS `security_logs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `username` varchar(50) NOT NULL,
              `action` varchar(100) NOT NULL,
              `details` text DEFAULT NULL,
              `ip_address` varchar(45) NOT NULL,
              `user_agent` varchar(255) DEFAULT NULL,
              `status` enum('success','failure','warning') DEFAULT 'success',
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {}
    
        $ip = $_SERVER['REMOTE_ADDR'];
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $conn->prepare("INSERT INTO security_logs (username, action, details, ip_address, user_agent, status) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("ssssss", $username, $action, $details, $ip, $agent, $status);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Menü ve sistem ayarları
$sidebarConfig = [
    'logo' => '../system/image/logo-png.png',
    'title' => 'Yönetim Paneli',
    'items' => [
        [
            'url' => 'index.php',
            'icon' => 'fas fa-home',
            'text' => 'Dashboard'
        ],
        [
            'url' => 'general_settings.php',
            'icon' => 'fas fa-cog',
            'text' => 'Site Ayarları'
        ],
        [
            'url' => 'members.php',
            'icon' => 'fas fa-users',
            'text' => 'Üye Yönetimi'
        ],
        [
            'url' => 'icerik-yonetimi.php',
            'icon' => 'fas fa-newspaper',
            'text' => 'İçerik Yönetimi'
        ],
        [
            'url' => 'etkinlikler.php',
            'icon' => 'fas fa-calendar-alt',
            'text' => 'Etkinlikler'
        ],
        [
            'url' => 'projeler.php',
            'icon' => 'fas fa-project-diagram',
            'text' => 'Projeler'
        ],
        [
            'url' => 'galeri.php',
            'icon' => 'fas fa-images',
            'text' => 'Galeri'
        ],
        [
            'url' => 'bagislar.php',
            'icon' => 'fas fa-hand-holding-heart',
            'text' => 'Bağışlar'
        ],
        [
            'url' => 'cron_settings.php',
            'icon' => 'fas fa-clock',
            'text' => 'Cron Ayarları'
        ],
        [
            'url' => 'reports.php',
            'icon' => 'fas fa-chart-bar',
            'text' => 'Raporlar'
        ],
        [
            'url' => 'admin_settings.php',
            'icon' => 'fas fa-user-shield',
            'text' => 'Yönetici Ayarları'
        ]
    ]
];

$topMenuConfig = [
    'items' => [
        [
            'url' => '#',
            'text' => 'Anasayfa',
            'hasDropdown' => false
        ],
        [
            'text' => 'İşlemler',
            'hasDropdown' => true,
            'dropdownItems' => [
                [
                    'url' => '#',
                    'icon' => 'fas fa-plus-circle',
                    'text' => 'Yeni Üye Ekle'
                ],
                [
                    'url' => '#',
                    'icon' => 'fas fa-edit',
                    'text' => 'İçerik Düzenle'
                ],
                [
                    'url' => '#',
                    'icon' => 'fas fa-tasks',
                    'text' => 'Görev Yönetimi'
                ],
                [
                    'isDivider' => true
                ],
                [
                    'url' => '#',
                    'icon' => 'fas fa-cog',
                    'text' => 'Sistem Ayarları'
                ]
            ]
        ],
        [
            'text' => 'Raporlar',
            'hasDropdown' => true,
            'dropdownItems' => [
                [
                    'url' => '#',
                    'icon' => 'fas fa-chart-line',
                    'text' => 'Üye İstatistikleri'
                ],
                [
                    'url' => '#',
                    'icon' => 'fas fa-hand-holding-usd',
                    'text' => 'Bağış Raporları'
                ],
                [
                    'url' => '#',
                    'icon' => 'fas fa-calendar-check',
                    'text' => 'Etkinlik Raporları'
                ]
            ]
        ],
        [
            'text' => 'Yardım',
            'hasDropdown' => true,
            'dropdownItems' => [
                [
                    'url' => '#',
                    'icon' => 'fas fa-book',
                    'text' => 'Kullanım Kılavuzu'
                ],
                [
                    'url' => 'sss.php',
                    'icon' => 'fas fa-question-circle',
                    'text' => 'SSS'
                ],
                [
                    'url' => 'destekal.php',
                    'icon' => 'fas fa-headset',
                    'text' => 'Destek Al'
                ]
            ]
        ]
    ]
];

$userMenuConfig = [
    'profileImage' => 'https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png',
    'name' => 'Admin',
    'role' => 'Yönetici',
    'dropdownItems' => [
        [
            'url' => '#',
            'icon' => 'fas fa-user',
            'text' => 'Profil'
        ],
        [
            'url' => 'ayarlar.php',
            'icon' => 'fas fa-cog',
            'text' => 'Ayarlar'
        ],
        [
            'url' => '#',
            'icon' => 'fas fa-bell',
            'text' => 'Bildirimler'
        ],
        [
            'isDivider' => true
        ],
        [
            'url' => 'logout.php',
            'icon' => 'fas fa-sign-out-alt',
            'text' => 'Çıkış Yap',
            'class' => 'text-danger'
        ]
    ]
];
?>