<?php
session_start();
include('../database.php');
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim']);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $username = $_SESSION["username"];
    
    // Check if key exists and belongs to user
    $stmt = $conn->prepare("SELECT api_key FROM api_keys WHERE id = ? AND created_by = ?");
    $stmt->bind_param("is", $id, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $api_key_masked = substr($row['api_key'], 0, 8) . '...';
        
        $del_stmt = $conn->prepare("DELETE FROM api_keys WHERE id = ?");
        $del_stmt->bind_param("i", $id);
        
        if ($del_stmt->execute()) {
            // Log security event
            if (function_exists('logSecurity')) {
                logSecurity($conn, $username, "API Anahtarı Silindi", "Anahtar ID: $id ($api_key_masked)");
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız: ' . $conn->error]);
        }
        $del_stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Anahtar bulunamadı veya bu anahtarı silme yetkiniz yok.']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>
