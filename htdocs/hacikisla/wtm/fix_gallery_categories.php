<?php
require_once 'config.php';
require_once '../database.php';

echo "<h2>Galeri Kategorileri Temizleme İşlemi</h2>";

// Mevcut kategorileri listele
echo "<h3>Mevcut Kategoriler (Temizlik Öncesi):</h3>";
$result = $conn->query("SELECT * FROM gallery_categories ORDER BY category_name, display_order");
$categories = $result->fetch_all(MYSQLI_ASSOC);
echo "<p>Toplam kategori sayısı: " . count($categories) . "</p>";

// Tekrarlanan kategorileri sil (sadece en düşük ID'li olanı kalsın)
echo "<h3>Tekrarlanan Kategorileri Temizleme...</h3>";

// Her kategori adı için sadece en düşük ID'li olanı bırak
$cleanup_sql = "
DELETE gc1 FROM gallery_categories gc1
INNER JOIN gallery_categories gc2 
WHERE gc1.id > gc2.id 
AND gc1.category_name = gc2.category_name
";

if ($conn->query($cleanup_sql)) {
    echo "<p style='color: green;'>✓ Tekrarlanan kategoriler temizlendi!</p>";
} else {
    echo "<p style='color: red;'>✗ Temizleme hatası: " . $conn->error . "</p>";
}

// Tabloyu yeniden yapılandır - UNIQUE constraint ekle
echo "<h3>Veritabanı Yapısını Güncelleme...</h3>";

// Önce mevcut tabloyu yedekle
$backup_sql = "CREATE TABLE IF NOT EXISTS gallery_categories_backup AS SELECT * FROM gallery_categories";
if ($conn->query($backup_sql)) {
    echo "<p style='color: blue;'>✓ Yedek tablo oluşturuldu!</p>";
}

// Yeni tablo yapısını oluştur
$new_table_sql = "
CREATE TABLE IF NOT EXISTS gallery_categories_new (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_category_order (category_name, display_order),
    UNIQUE KEY unique_category_name (category_name)
)";

if ($conn->query($new_table_sql)) {
    echo "<p style='color: green;'>✓ Yeni tablo yapısı oluşturuldu!</p>";
    
    // Temizlenmiş verileri yeni tabloya aktar
    $transfer_sql = "
    INSERT IGNORE INTO gallery_categories_new (category_name, description, display_order, created_at)
    SELECT DISTINCT category_name, description, display_order, created_at 
    FROM gallery_categories 
    ORDER BY id ASC
    ";
    
    if ($conn->query($transfer_sql)) {
        echo "<p style='color: green;'>✓ Veriler yeni tabloya aktarıldı!</p>";
        
        // Eski tabloyu sil ve yenisini yeniden adlandır
        $conn->query("DROP TABLE gallery_categories");
        $conn->query("RENAME TABLE gallery_categories_new TO gallery_categories");
        
        echo "<p style='color: green;'>✓ Tablo yapısı güncellendi!</p>";
    } else {
        echo "<p style='color: red;'>✗ Veri aktarım hatası: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Yeni tablo oluşturma hatası: " . $conn->error . "</p>";
}

// Varsayılan kategorileri ekle
echo "<h3>Varsayılan Kategorileri Ekleme...</h3>";

$default_categories = [
    ['Genel', 'Genel galeri kategorisi', 0],
    ['Fotoğraflar', 'Köyümüzden çeşitli fotoğraflar', 1],
    ['Videolar', 'Köyümüzden çeşitli videolar', 2],
    ['Etkinlikler', 'Köyümüzde düzenlenen etkinliklerden görüntüler', 3],
    ['Projeler', 'Köyümüzde gerçekleştirilen projelerden görüntüler', 4],
    ['Tarihi Yerler', 'Köyümüzdeki tarihi yerlerden görüntüler', 5],
    ['Doğa', 'Köyümüzün doğal güzelliklerinden görüntüler', 6]
];

foreach ($default_categories as $category) {
    $stmt = $conn->prepare("INSERT IGNORE INTO gallery_categories (category_name, description, display_order) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $category[0], $category[1], $category[2]);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo "<p style='color: green;'>✓ '{$category[0]}' kategorisi eklendi!</p>";
        } else {
            echo "<p style='color: orange;'>- '{$category[0]}' kategorisi zaten mevcut!</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ '{$category[0]}' kategorisi eklenirken hata: " . $stmt->error . "</p>";
    }
    $stmt->close();
}

// Son durumu göster
echo "<h3>Temizlik Sonrası Kategoriler:</h3>";
$result = $conn->query("SELECT * FROM gallery_categories ORDER BY display_order ASC");
$final_categories = $result->fetch_all(MYSQLI_ASSOC);

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Kategori Adı</th><th>Açıklama</th><th>Sıra</th><th>Oluşturma Tarihi</th></tr>";
foreach ($final_categories as $cat) {
    echo "<tr>";
    echo "<td>" . $cat['id'] . "</td>";
    echo "<td>" . htmlspecialchars($cat['category_name']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['description']) . "</td>";
    echo "<td>" . $cat['display_order'] . "</td>";
    echo "<td>" . $cat['created_at'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><strong>Toplam kategori sayısı: " . count($final_categories) . "</strong></p>";

echo "<h3>İşlem Tamamlandı!</h3>";
echo "<p style='color: green; font-weight: bold;'>✓ Artık aynı kategori adı ve sıra numarası tekrar eklenemez!</p>";
echo "<p><a href='galeri.php'>Galeri sayfasına dön</a></p>";

$conn->close();
?>