<?php
require 'config.php';
require 'database.php';

$result = $conn->query("SELECT id, title, image FROM news ORDER BY id DESC LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id'] . " - Title: " . $row['title'] . " - Image: " . $row['image'] . "<br>";
    }
} else {
    echo "Sorgu hatası: " . $conn->error;
}
?>