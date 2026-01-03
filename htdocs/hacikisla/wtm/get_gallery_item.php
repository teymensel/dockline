<?php
// Veritabanı bağlantısını include et
include('../database.php');

// ID parametresini al
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // Galeri öğesini çek
    $query = "SELECT g.*, c.category_name FROM gallery g 
              LEFT JOIN gallery_categories c ON g.category_id = c.id 
              WHERE g.id = $id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $item = $result->fetch_assoc();
        
        // JSON olarak döndür
        header('Content-Type: application/json');
        echo json_encode($item);
    } else {
        // Hata durumunda
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Galeri öğesi bulunamadı.']);
    }
} else {
    // Geçersiz ID durumunda
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Geçersiz ID.']);
}
?>