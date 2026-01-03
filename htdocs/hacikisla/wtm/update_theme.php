<?php
session_start();
include('../database.php');

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (isset($_POST['theme']) && ($_POST['theme'] === 'light' || $_POST['theme'] === 'dark')) {
    $theme = $_POST['theme'];
    $username = $_SESSION["username"];
    
    // Update theme in database
    $stmt = $conn->prepare("UPDATE admin_settings SET theme = ? WHERE username = ?");
    $stmt->bind_param("ss", $theme, $username);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid theme']);
}
?>