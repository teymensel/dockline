<?php
// En üstte, kaçış yok
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<pre>";
echo "1️⃣ PHP ÇALIŞIYOR\n";

// db.php dosyasının varlığını kontrol et
$dbFile = __DIR__ . "/database.php";

if (!file_exists($dbFile)) {
    die("❌ HATA: database.php DOSYASI BULUNAMADI → " . $dbFile);
}

echo "2️⃣ database.php DOSYASI BULUNDU\n";

// database.php dosyasını dahil et
require_once $dbFile;

echo "3️⃣ database.php YÜKLENDİ\n";

// $conn değişkeni var mı?
if (!isset($conn)) {
    die("❌ HATA: \$conn değişkeni TANIMLI DEĞİL (database.php içinde oluşturulmamış)");
}

echo "4️⃣ \$conn DEĞİŞKENİ VAR\n";

// mysqli nesnesi mi?
if (!($conn instanceof mysqli)) {
    die("❌ HATA: \$conn bir mysqli nesnesi değil");
}

echo "5️⃣ mysqli NESNESİ OLUŞTU\n";

// bağlantı hatası var mı?
if ($conn->connect_error) {
    die("❌ VERİTABANI BAĞLANTI HATASI: " . $conn->connect_error);
}

echo "6️⃣ VERİTABANINA BAŞARIYLA BAĞLANILDI\n";

// basit sorgu
$result = $conn->query("SELECT DATABASE() AS db");

if (!$result) {
    die("❌ SORGU HATASI: " . $conn->error);
}

$row = $result->fetch_assoc();
echo "7️⃣ AKTİF VERİTABANI: " . $row['db'] . "\n";

echo "🎉 HER ŞEY ÇALIŞIYOR\n";
echo "</pre>";
