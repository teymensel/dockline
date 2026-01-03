<?php
// Veritabanı bağlantısını include et
include('../database.php');

// ID parametresini al
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // Kategoriyi çek
    $query = "SELECT * FROM gallery_categories WHERE id = $id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $category = $result->fetch_assoc();
        
        // JSON olarak döndür
        header('Content-Type: application/json');
        echo json_encode($category);
    } else {
        // Hata durumunda
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Kategori bulunamadı.']);
    }
} else {
    // Geçersiz ID durumunda
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Geçersiz ID.']);
}
?>