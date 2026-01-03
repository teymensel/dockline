<?php
include('../database.php');
session_start();

if (!isset($_SESSION["logged_in"])) {
    die(json_encode(['success' => false, 'message' => 'Yetkisiz erişim']));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $form_type = $_POST["form_type"] ?? '';
    
    switch ($form_type) {
        case 'general':
            $defaults = [
                'title' => 'Hacıkışla Köyü Derneği',
                'meta_title' => 'Hacıkışla Köyü Derneği - Resmi Web Sitesi',
                'meta_description' => 'Hacıkışla Köyü Derneği resmi web sitesi',
                'keywords' => 'hacıkışla, dernek, köy',
                'copyright' => '© ' . date('Y') . ' Hacıkışla Köyü Derneği',
                'registration_enabled' => 1,
                'comments_enabled' => 1
            ];
            
            $sql = "UPDATE site SET 
                    title = ?,
                    meta_title = ?,
                    meta_description = ?,
                    keywords = ?,
                    copyright = ?,
                    registration_enabled = ?,
                    comments_enabled = ? 
                    WHERE id = 1";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssii", 
                $defaults['title'],
                $defaults['meta_title'],
                $defaults['meta_description'],
                $defaults['keywords'],
                $defaults['copyright'],
                $defaults['registration_enabled'],
                $defaults['comments_enabled']
            );
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => $conn->error]);
            }
            $stmt->close();
            break;
            
        // Diğer form tipleri için de default değerler ekleyin
        default:
            echo json_encode(['success' => false, 'message' => 'Geçersiz form tipi']);
    }
}
?>