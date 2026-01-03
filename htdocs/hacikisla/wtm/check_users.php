<?php
include('../database.php');

echo "<h2>Admin Settings Tablosu Kontrolü</h2>";

// Tablo var mı kontrol et
$result = $conn->query("SHOW TABLES LIKE 'admin_settings'");
if ($result->num_rows == 0) {
    echo "<p style='color: red;'>admin_settings tablosu bulunamadı!</p>";
    
    // Tabloyu oluştur
    $create_table = "CREATE TABLE admin_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        name VARCHAR(50),
        surname VARCHAR(50),
        admin_role VARCHAR(20) DEFAULT 'staff',
        theme VARCHAR(10) DEFAULT 'light',
        create_ipadress VARCHAR(45),
        last_ipadress VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_table)) {
        echo "<p style='color: green;'>admin_settings tablosu oluşturuldu!</p>";
        
        // Varsayılan admin kullanıcısı ekle
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO admin_settings (username, password, email, name, surname, admin_role, create_ipadress, last_ipadress) 
                        VALUES ('admin', '$hashed_password', 'admin@hacikislakoyu.org', 'Admin', 'User', 'system_admin', '127.0.0.1', '127.0.0.1')";
        
        if ($conn->query($insert_admin)) {
            echo "<p style='color: green;'>Varsayılan admin kullanıcısı eklendi!</p>";
            echo "<p><strong>Kullanıcı Adı:</strong> admin</p>";
            echo "<p><strong>Şifre:</strong> admin123</p>";
        } else {
            echo "<p style='color: red;'>Admin kullanıcısı eklenirken hata: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: red;'>Tablo oluşturulurken hata: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>admin_settings tablosu mevcut!</p>";
    
    // Mevcut kullanıcıları listele
    $users = $conn->query("SELECT username, email, name, surname, admin_role FROM admin_settings");
    if ($users->num_rows > 0) {
        echo "<h3>Mevcut Kullanıcılar:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Kullanıcı Adı</th><th>Email</th><th>Ad</th><th>Soyad</th><th>Rol</th></tr>";
        while ($user = $users->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['surname']) . "</td>";
            echo "<td>" . htmlspecialchars($user['admin_role']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>Hiç kullanıcı bulunamadı!</p>";
        
        // Varsayılan admin kullanıcısı ekle
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO admin_settings (username, password, email, name, surname, admin_role, create_ipadress, last_ipadress) 
                        VALUES ('admin', '$hashed_password', 'admin@hacikislakoyu.org', 'Admin', 'User', 'system_admin', '127.0.0.1', '127.0.0.1')";
        
        if ($conn->query($insert_admin)) {
            echo "<p style='color: green;'>Varsayılan admin kullanıcısı eklendi!</p>";
            echo "<p><strong>Kullanıcı Adı:</strong> admin</p>";
            echo "<p><strong>Şifre:</strong> admin123</p>";
        } else {
            echo "<p style='color: red;'>Admin kullanıcısı eklenirken hata: " . $conn->error . "</p>";
        }
    }
}

$conn->close();
?>