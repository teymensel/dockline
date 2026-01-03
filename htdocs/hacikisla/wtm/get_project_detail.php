<?php
// Veritabanı bağlantısını include et
include('../database.php');
date_default_timezone_set('Europe/Istanbul');

// Oturum başlat
session_start();

// Yalnızca yetkili kullanıcılar erişebilsin
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim']);
    exit;
}

// Content-Type header'ını ayarla
header('Content-Type: application/json');

// Proje ID'sini al
$project_id = $_GET['id'] ?? 0;

if (!$project_id || !is_numeric($project_id)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz proje ID']);
    exit;
}

try {
    // Proje detaylarını veritabanından çek
    $sql = "SELECT * FROM projects WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $project = $result->fetch_assoc();
        
        // HTML içeriğini temizle
        if ($project['content']) {
            $project['content'] = html_entity_decode($project['content']);
        }
        
        echo json_encode([
            'success' => true,
            'project' => $project
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Proje bulunamadı'
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}

$conn->close();
?>