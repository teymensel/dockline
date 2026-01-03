<?php
// Ensure no whitespace or output before session_start
ob_start(); // Start output buffering to prevent "headers already sent" errors
include('../database.php');
require_once 'config.php';
date_default_timezone_set('Europe/Istanbul');
session_start();

// Kullanıcı giriş kontrolü
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

// Kullanıcı bilgilerini al
$username = $_SESSION["username"] ?? null;
if (!$username) {
    header("Location: login.php");
    exit;
}

// Kullanıcı bilgilerini veritabanından al
$sql = "SELECT * FROM admin_settings WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
// Veritabanından kullanıcı bilgilerini çek
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $nickname = $row["username"];
    $create_ip = $row["create_ipadress"];
    $last_ip = $row["last_ipadress"];
    $email = $row["email"];
    $name = $row["name"];
    $surname = $row["surname"];
    $admin_role = $row["admin_role"];
    $theme = isset($row["theme"]) ? $row["theme"] : "light"; // Get theme preference
    $profile_image = isset($row["profile_image"]) ? $row["profile_image"] : "default-avatar.png"; // Get profile image
} else {
    $name = "Bilinmeyen";
    $surname = "Bilinmeyen";
    $email = "Bilinmeyen";
    $admin_role = "Bilinmeyen";
    $theme = "light"; // Default theme
    $profile_image = "default-avatar.png"; // Default profile image
}

// Ödeme sistemlerini yükle
$payment_gateways = getPaymentGateways($conn);
$active_gateways = array_filter($payment_gateways, function($gateway) {
    return $gateway['is_active'];
});

// Bağış durumları
$donation_statuses = [
    'pending' => 'Beklemede',
    'approved' => 'Onaylandı',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal Edildi',
    'refunded' => 'Geri Ödendi'
];

// Sayfalama ve filtreleme ayarları
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

// Filtreleme parametreleri
$filters = [
    'status' => $_GET['status'] ?? '',
    'date_start' => $_GET['date_start'] ?? '',
    'date_end' => $_GET['date_end'] ?? '',
    'search' => $_GET['search'] ?? '',
    'payment_method' => $_GET['payment_method'] ?? ''
];

$status_filter = $filters['status'];
$date_start = $filters['date_start'];
$date_end = $filters['date_end'];
$search = $filters['search'];

// Bağış işlemleri
processDonationActions($conn, $username);

// Bağışları getir
$donations = getDonations($conn, $filters, $limit, $offset);
$total_records = getTotalDonations($conn, $filters);
$total_pages = ceil($total_records / $limit);

// İstatistikler
$stats = getDonationStats($conn);

// Üyeleri getir (bağış ekleme formu için)
$members = getMembers($conn);

/****************************
*  FONKSİYON TANIMLARI
****************************/
function getUserInfo($conn, $username) {
    $stmt = $conn->prepare("SELECT * FROM admin_settings WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return [
        'name' => 'Bilinmeyen',
        'surname' => 'Bilinmeyen',
        'email' => 'Bilinmeyen',
        'admin_role' => 'Bilinmeyen',
        'theme' => 'light',
        'profile_image' => 'default-avatar.png'
    ];
}

function getPaymentGateways($conn) {
    $gateways = [];
    $result = $conn->query("SELECT * FROM payment_gateways ORDER BY id");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['credentials'] = !empty($row['credentials']) ? json_decode($row['credentials'], true) : [];
            $gateways[$row['name']] = $row;
        }
    }
    return $gateways;
}

function processDonationActions($conn, $username) {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        if (isset($_POST["add_donation"])) {
            handleAddDonation($conn, $username);
        } elseif (isset($_POST["update_status"])) {
            handleUpdateStatus($conn);
        } elseif (isset($_POST["delete_donation"])) {
            handleDeleteDonation($conn);
        } elseif (isset($_POST["update_gateway"])) {
            handleUpdateGateway($conn);
        }
    }
}

function handleAddDonation($conn, $username) {
    try {
        $stmt = $conn->prepare("INSERT INTO donations
            (user_id, donor_name, donor_email, donor_phone, amount, payment_method,
             payment_gateway, donation_date, notes, status, payment_status, created_by, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $user_id = !empty($_POST["member_id"]) ? $_POST["member_id"] : null;
        $status = 'pending';
        $payment_status = ($_POST["payment_method"] == 'cash') ? 'completed' : 'pending';
        $ip = $_SERVER['REMOTE_ADDR'];
        // Ödeme ağ geçidini belirle
        $payment_gateway = ($_POST["payment_method"] == 'paytr' || $_POST["payment_method"] == 'iyzico') ? $_POST["payment_method"] : null;
        $stmt->bind_param("isssdssssssss",
            $user_id,
            $_POST["donor_name"],
            $_POST["donor_email"],
            $_POST["donor_phone"],
            $_POST["amount"],
            $_POST["payment_method"],
            $payment_gateway,
            $_POST["donation_date"],
            $_POST["notes"],
            $status,
            $payment_status,
            $username,
            $ip
        );
        if ($stmt->execute()) {
            $donation_id = $stmt->insert_id;
            // Ödeme işlemi başlat (eğer online ödeme ise)
            if (in_array($_POST["payment_method"], ['paytr', 'iyzico'])) {
                initPaymentProcess($conn, $donation_id, $_POST["payment_method"]);
            }
            $_SESSION['success_message'] = "Bağış başarıyla eklendi.";
            header("Location: donations.php");
            exit;
        } else {
            throw new Exception("Bağış eklenirken bir hata oluştu: " . $stmt->error);
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header("Location: donations.php");
        exit;
    }
}

function initPaymentProcess($conn, $donation_id, $gateway_name) {
    // Ödeme işlemini başlat (PayTR veya Iyzico için)
    // Bu kısım ödeme ağ geçidine göre özelleştirilecek
    // Örnek olarak PayTR için:
    if ($gateway_name == 'paytr') {
        $gateway = getPaymentGatewayConfig($conn, 'paytr');
        $donation = getDonationById($conn, $donation_id);
        // PayTR token oluştur
        $hash_str = $gateway['credentials']['merchant_id'] .
                   $donation['ip_address'] .
                   $donation_id .
                   $donation['donor_email'] .
                   ($donation['amount'] * 100) .
                   'TL' .
                   $gateway['credentials']['merchant_salt'];
        $token = base64_encode(hash_hmac('sha256', $hash_str, $gateway['credentials']['merchant_key'], true));
        // Ödeme formunu oluştur ve session'a kaydet
        $_SESSION['payment_data'] = [
            'merchant_id' => $gateway['credentials']['merchant_id'],
            'user_ip' => $donation['ip_address'],
            'merchant_oid' => $donation_id,
            'email' => $donation['donor_email'],
            'payment_amount' => $donation['amount'] * 100,
            'currency' => 'TL',
            'user_name' => $donation['donor_name'],
            'payment_gateway' => 'paytr',
            'paytr_token' => $token
        ];
    }
}

function getDonationById($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM donations WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getPaymentGatewayConfig($conn, $name) {
    $stmt = $conn->prepare("SELECT * FROM payment_gateways WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();
    $gateway = $result->fetch_assoc();
    $gateway['credentials'] = !empty($gateway['credentials']) ? json_decode($gateway['credentials'], true) : [];
    return $gateway;
}

function handleUpdateStatus($conn) {
    $donation_id = $_POST["donation_id"];
    $new_status = $_POST["new_status"];
    try {
        $stmt = $conn->prepare("UPDATE donations SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $donation_id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Bağış durumu başarıyla güncellendi.";
        } else {
            $_SESSION['error_message'] = "Bağış durumu güncellenirken bir hata oluştu: " . $stmt->error;
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Hata: " . $e->getMessage();
    }
    header("Location: donations.php");
    exit;
}

function handleDeleteDonation($conn) {
    $donation_id = $_POST["donation_id"];
    try {
        $stmt = $conn->prepare("DELETE FROM donations WHERE id = ?");
        $stmt->bind_param("i", $donation_id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Bağış başarıyla silindi.";
        } else {
            $_SESSION['error_message'] = "Bağış silinirken bir hata oluştu: " . $stmt->error;
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Hata: " . $e->getMessage();
    }
    header("Location: donations.php");
    exit;
}

function handleUpdateGateway($conn) {
    if (isset($_POST['gateways'])) {
        foreach ($_POST['gateways'] as $name => $data) {
            $is_active = isset($data['active']) ? 1 : 0;
            $display_name = $data['display_name'];
            $credentials = isset($data['credentials']) ? json_encode($data['credentials']) : null;
            
            $stmt = $conn->prepare("UPDATE payment_gateways SET is_active = ?, display_name = ?, credentials = ? WHERE name = ?");
            $stmt->bind_param("isss", $is_active, $display_name, $credentials, $name);
            $stmt->execute();
        }
        $_SESSION['success_message'] = "Ödeme sistemleri başarıyla güncellendi.";
    }
    header("Location: donations.php");
    exit;
}

// Bağışları getirme fonksiyonu
function getDonations($conn, $filters, $limit, $offset) {
    // Tablo adını members'dan users'a değiştirdim
    $query = "SELECT d.*, u.name as member_name, u.surname as member_surname
              FROM donations d
              LEFT JOIN users u ON d.user_id = u.id
              WHERE 1=1";
    $params = [];
    $types = "";
    
    // Filtreleri uygula
    if (!empty($filters['status'])) {
        $query .= " AND d.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if (!empty($filters['date_start'])) {
        $query .= " AND d.donation_date >= ?";
        $params[] = $filters['date_start'];
        $types .= "s";
    }
    
    if (!empty($filters['date_end'])) {
        $query .= " AND d.donation_date <= ?";
        $params[] = $filters['date_end'];
        $types .= "s";
    }
    
    if (!empty($filters['search'])) {
        $search_term = "%" . $filters['search'] . "%";
        $query .= " AND (d.donor_name LIKE ? OR d.donor_email LIKE ? OR u.name LIKE ? OR u.surname LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ssss";
    }
    
    if (!empty($filters['payment_method'])) {
        $query .= " AND d.payment_method = ?";
        $params[] = $filters['payment_method'];
        $types .= "s";
    }
    
    // Sıralama
    $query .= " ORDER BY d.donation_date DESC";
    
    // Sayfalama
    $query .= " LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    $types .= "ii";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

// Toplam bağış sayısını getirme fonksiyonu
function getTotalDonations($conn, $filters) {
    // Tablo adını members'dan users'a değiştirdim
    $query = "SELECT COUNT(*) as total FROM donations d
              LEFT JOIN users u ON d.user_id = u.id
              WHERE 1=1";
    $params = [];
    $types = "";
    
    // Filtreleri uygula
    if (!empty($filters['status'])) {
        $query .= " AND d.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if (!empty($filters['date_start'])) {
        $query .= " AND d.donation_date >= ?";
        $params[] = $filters['date_start'];
        $types .= "s";
    }
    
    if (!empty($filters['date_end'])) {
        $query .= " AND d.donation_date <= ?";
        $params[] = $filters['date_end'];
        $types .= "s";
    }
    
    if (!empty($filters['search'])) {
        $search_term = "%" . $filters['search'] . "%";
        $query .= " AND (d.donor_name LIKE ? OR d.donor_email LIKE ? OR u.name LIKE ? OR u.surname LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ssss";
    }
    
    if (!empty($filters['payment_method'])) {
        $query .= " AND d.payment_method = ?";
        $params[] = $filters['payment_method'];
        $types .= "s";
    }
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total'];
}

// Bağış istatistiklerini getirme fonksiyonu
function getDonationStats($conn) {
    $stats = [
        'total_amount' => 0,
        'total_count' => 0,
        'by_status' => [],
        'by_payment_method' => []
    ];
    
    // Toplam miktar ve sayı
    $result = $conn->query("SELECT SUM(amount) as total_amount, COUNT(*) as total_count FROM donations");
    if ($row = $result->fetch_assoc()) {
        $stats['total_amount'] = $row['total_amount'] ?? 0;
        $stats['total_count'] = $row['total_count'] ?? 0;
    }
    
    // Durumlara göre dağılım
    $result = $conn->query("SELECT status, COUNT(*) as count, SUM(amount) as total FROM donations GROUP BY status");
    while ($row = $result->fetch_assoc()) {
        $stats['by_status'][$row['status']] = [
            'count' => $row['count'],
            'total' => $row['total']
        ];
    }
    
    // Ödeme yöntemlerine göre dağılım
    $result = $conn->query("SELECT payment_method, COUNT(*) as count, SUM(amount) as total FROM donations GROUP BY payment_method");
    while ($row = $result->fetch_assoc()) {
        $stats['by_payment_method'][$row['payment_method']] = [
            'count' => $row['count'],
            'total' => $row['total']
        ];
    }
    
    return $stats;
}

// Üyeleri getirme fonksiyonu
function getMembers($conn) {
    $members = [];
    // Tablo adını members'dan users'a değiştirdim
    $result = $conn->query("SELECT id, name, surname FROM users ORDER BY name, surname");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $members[$row['id']] = $row['name'] . ' ' . $row['surname'];
        }
    }
    return $members;
}

// Hata ve başarı mesajları
$error_message = $_SESSION['error_message'] ?? null;
$success_message = $_SESSION['success_message'] ?? null;

// Mesajları gösterdikten sonra session'dan temizle
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği - Yönetim Paneli</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            <?php if($theme === "dark"): ?>
            /* Dark Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #e9ecef;
            --gray-dark: #ced4da;
            --gray-medium: #adb5bd;
            --gray-light: #2d3748;
            --text-color: #f8f9fa;
            --body-bg: #121212;
            --card-bg: #1e1e1e;
            --border-color: rgba(255,255,255,0.1);
            --input-bg: #2d3748;
            --input-color: #f8f9fa;
            --input-border: #4a5568;
            --table-header-bg: #2d3748;
            --table-header-color: #f8f9fa;
            --table-border: #4a5568;
            --dropdown-bg: #1e1e1e;
            --dropdown-hover: #2d3748;
            --btn-default-bg: #2d3748;
            --btn-default-color: #f8f9fa;
            --timeline-dot-bg: #2d3748;
            --timeline-bg: #1e1e1e;
            <?php else: ?>
            /* Light Theme Variables */
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #1f2937;
            --gray-dark: #374151;
            --gray-medium: #6b7280;
            --gray-light: #f3f4f6;
            --text-color: #111827;
            --body-bg: #f9fafb;
            --card-bg: #ffffff;
            --border-color: rgba(0,0,0,0.1);
            --input-bg: #ffffff;
            --input-color: #111827;
            --input-border: #d1d5db;
            --table-header-bg: #f3f4f6;
            --table-header-color: #111827;
            --table-border: #e5e7eb;
            --dropdown-bg: #ffffff;
            --dropdown-hover: #f3f4f6;
            --btn-default-bg: #f3f4f6;
            --btn-default-color: #111827;
            --timeline-dot-bg: #f3f4f6;
            --timeline-bg: #ffffff;
            <?php endif; ?>
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 70px;
            --topbar-height: 70px;
            --transition-speed: 0.3s;
            --border-radius: 12px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        * {margin: 0; padding: 0; box-sizing: border-box;}
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: var(--body-bg);
            color: var(--text-color);
            overflow-x: hidden;
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }
        ::-webkit-scrollbar {width: 6px; height: 6px;}
        ::-webkit-scrollbar-track {background: var(--gray-light); border-radius: 3px;}
        ::-webkit-scrollbar-thumb {background: var(--accent-color); border-radius: 3px; transition: all 0.3s ease;}
        ::-webkit-scrollbar-thumb:hover {background: var(--primary-color);}
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--card-bg);
            color: var(--text-color);
            overflow-y: auto;
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            box-shadow: 1px 0 10px rgba(0,0,0,0.05);
            margin: 0;
        }
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar-header {
            padding: 20px;
            text-align: center;
        }
        .sidebar-header img {
            max-width: 120px;
            margin-bottom: 10px;
            transition: all var(--transition-speed) ease;
        }
        .nav-menu {padding: 15px 0;}
        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            border-radius: 8px;
            margin: 5px 10px;
            color: var(--gray-medium);
        }
        .nav-item:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .nav-item.active {
            background: var(--primary-color);
            color: white;
        }
        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        .topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topbar-height);
            background: var(--card-bg);
            display: flex;
            align-items: center;
            padding: 0 25px;
            z-index: 999;
            transition: all var(--transition-speed) ease;
            box-shadow: 0 1px 10px rgba(0,0,0,0.05);
            margin: 0;
        }
        .topbar.sidebar-collapsed {left: var(--sidebar-collapsed-width);}
        .toggle-sidebar {
            font-size: 1.2rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all var(--transition-speed) ease;
            color: var(--gray-medium);
        }
        .toggle-sidebar:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .user-info {
            margin-left: auto;
            position: relative;
        }
        .user-info-content {
            display: flex;
            align-items: center;
            padding: 8px 15px;
            border-radius: 50px;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        .user-info-content:hover {background: var(--gray-light);}
        .user-info img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }
        .user-info .user-details {display: flex; flex-direction: column;}
        .user-info .user-name {font-weight: 600; font-size: 0.9rem;}
        .user-info .user-role {font-size: 0.8rem; color: var(--gray-medium);}
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--dropdown-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1001;
            margin-top: 10px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .user-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .user-dropdown-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: var(--text-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .user-dropdown-item:hover {
            background: var(--dropdown-hover);
            color: var(--primary-color);
        }
        .user-dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding-top: var(--topbar-height);
            padding-left: 15px;
            padding-right: 15px;
            padding-bottom: 25px;
            transition: all var(--transition-speed) ease;
            min-height: 100vh;
            position: relative;
            z-index: 1;
            width: calc(100% - var(--sidebar-width));
        }
        .main-content.sidebar-collapsed {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }
        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
            overflow: hidden;
            color: var(--text-color);
            transition: background-color var(--transition-speed), border-color var(--transition-speed);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 20px;
            font-weight: 600;
            color: var(--text-color);
        }
        .bg-white {
            background-color: var(--card-bg) !important;
            color: var(--text-color);
        }
        .card-body {padding: 20px;}
        .alert {
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            border: none;
        }
        .form-control, .form-select {
            background-color: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--input-color);
            border-radius: var(--border-radius);
            padding: 10px 15px;
            transition: background-color var(--transition-speed), border-color var(--transition-speed), color var(--transition-speed);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
            background-color: var(--input-bg);
            color: var(--input-color);
        }
        .input-group-text {
            background-color: var(--btn-default-bg);
            border: 1px solid var(--input-border);
            color: var(--btn-default-color);
        }
        .btn {
            border-radius: var(--border-radius);
            padding: 8px 16px;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        .btn-success:hover {
            background-color: #3db1dc;
            border-color: #3db1dc;
        }
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: #fff;
        }
        .btn-warning:hover {
            background-color: #e67e22;
            border-color: #e67e22;
            color: #fff;
        }
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
        }
        .btn-outline-secondary {
            color: var(--text-color);
            border-color: var(--input-border);
        }
        .btn-outline-secondary:hover {
            background-color: var(--gray-light);
            color: var(--text-color);
            border-color: var(--input-border);
        }
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        .table {
            color: var(--text-color);
            border-color: var(--table-border);
        }
        .table-light, .bg-light {
            background-color: var(--table-header-bg) !important;
            color: var(--table-header-color);
        }
        .table-hover tbody tr:hover {
            background-color: var(--gray-light);
        }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }
        .top-menu {display: flex; margin-left: 30px;}
        .menu-item {position: relative; margin-right: 10px;}
        .menu-link {
            color: var(--text-color);
            text-decoration: none;
            padding: 8px 15px;
            display: flex;
            align-items: center;
            border-radius: 6px;
            transition: all var(--transition-speed) ease;
            font-weight: 500;
        }
        .menu-link:hover {
            background: var(--gray-light);
            color: var(--primary-color);
        }
        .menu-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--dropdown-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            margin-top: 10px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .menu-item:hover .menu-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .dropdown-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: var(--text-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .dropdown-item:hover {
            background: var(--dropdown-hover);
            color: var(--primary-color);
        }
        .dropdown-divider {
            height: 1px;
            background: var(--border-color);
            margin: 5px 0;
        }
        .nav-menu a {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .theme-toggle {
            margin-left: auto;
            margin-right: 15px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--gray-light);
            color: var(--text-color);
            transition: all var(--transition-speed) ease;
        }
        .theme-toggle:hover {
            background: var(--primary-color);
            color: white;
        }
        /* Dashboard Stilleri */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        .stat-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--text-color);
        }
        .stat-card p {
            color: var(--gray-medium);
            font-size: 0.9rem;
            margin-bottom: 0;
        }
        /* Bağış sayfası özel stilleri */
        .donation-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .filter-form {
            margin-bottom: 25px;
        }
        /* Activity Timeline */
        .activity-timeline {
            position: relative;
            padding-left: 30px;
        }
        .activity-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--border-color);
        }
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        .timeline-dot {
            position: absolute;
            left: -30px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.7rem;
            background-color: var(--primary-color);
        }
        .timeline-content {
            background: var(--timeline-bg);
            border-radius: 8px;
            padding: 15px;
            border: 1px solid var(--border-color);
            margin-bottom: 10px;
        }
        .timeline-content h6 {
            font-weight: 600;
            color: var(--text-color);
        }
        .timeline-content p {
            margin-bottom: 0;
            color: var(--gray-medium);
        }
        .bg-info {
            background-color: #4895ef !important;
        }
        .text-muted {
            color: var(--gray-medium) !important;
        }
        .fw-bold {
            color: var(--text-color);
        }
        .pagination .page-link {
            color: var(--text-color);
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        .pagination .page-item.disabled .page-link {
            color: var(--gray-medium);
        }
        @media (max-width: 1200px) {
            .search-bar {display: none;}
        }
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1050;
            }
            .sidebar.active {
                transform: translateX(0);
                box-shadow: 0 0 15px rgba(0,0,0,0.2);
            }
            .main-content, .main-content.sidebar-collapsed {
                margin-left: 0 !important;
                width: 100%;
                padding-left: 15px;
                padding-right: 15px;
            }
            .topbar, .topbar.sidebar-collapsed {
                left: 0 !important;
                width: 100%;
            }
            .top-menu {display: none;}
            .dashboard-stats {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            .theme-toggle {
                margin-right: auto;
                margin-left: 15px;
            }
        }
        @media (max-width: 768px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
            .filter-form .row > div {
                margin-bottom: 10px;
            }
            .pagination-container {
                flex-direction: column;
                gap: 10px;
            }
            .pagination-container .pagination {
                margin-top: 10px;
            }
        }

        /* Dark Theme Overrides */
        <?php if($theme === "dark"): ?>
        .text-muted { color: #adb5bd !important; }
        
        .table, .table td, .table th {
            color: #f8f9fa !important;
            background-color: #1e1e1e !important;
            border-color: #4a5568 !important;
        }
        .table-hover tbody tr:hover {
            background-color: #2d3748 !important;
        }
        /* Specific override for hovered cells if needed */
        .table-hover tbody tr:hover > td {
            background-color: #2d3748 !important;
        }
        .bg-light {
            background-color: #2d3748 !important;
            color: #f8f9fa !important;
        }
        
        .form-control, .form-select {
            background-color: #2d3748;
            border-color: #4a5568;
            color: #f8f9fa;
        }
        .form-control:focus, .form-select:focus {
            background-color: #2d3748;
            color: #f8f9fa;
        }
        .modal-content { background-color: #1e1e1e; color: #f8f9fa; }
        .modal-header, .modal-footer { border-color: #4a5568; }
        .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
        <?php endif; ?>
    </style>
</head>
<body class="<?php echo $theme === 'dark' ? 'dark-theme' : 'light-theme'; ?>">
    <!-- Sidebar -->
    <div class="sidebar <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'collapsed' : ''; ?>">
        <div class="sidebar-header">
            <img src="../system/image/logo-png.png" alt="Dernek Logo">
            <h5>Yönetim Paneli</h5>
        </div>
        <div class="nav-menu">
            <a href="index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="general_settings.php" class="nav-item">
                <i class="fas fa-cog"></i>
                <span>Site Ayarları</span>
            </a>
            <a href="members.php" class="nav-item active">
                <i class="fas fa-users"></i>
                <span>Üye Yönetimi</span>
            </a>
            <a href="icerik-yonetimi.php" class="nav-item">
                <i class="fas fa-newspaper"></i>
                <span>İçerik Yönetimi</span>
            </a>
            <a href="etkinlikler.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Etkinlikler</span>
            </a>
            <a href="projeler.php" class="nav-item">
                <i class="fas fa-project-diagram"></i>
                <span>Projeler</span>
            </a>
            <a href="galeri.php" class="nav-item">
                <i class="fas fa-images"></i>
                <span>Galeri</span>
            </a>
            <a href="donations.php" class="nav-item">
                <i class="fas fa-hand-holding-heart"></i>
                <span>Bağışlar</span>
            </a>
            <a href="cron_settings.php" class="nav-item">
                <i class="fas fa-clock"></i>
                <span>Cron Ayarları</span>
            </a>
            <a href="reports.php" class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Raporlar</span>
            </a>
            <a href="admin_settings.php" class="nav-item">
                <i class="fas fa-user-shield"></i>
                <span>Yönetici Ayarları</span>
            </a>
        </div>
    </div>
    <!-- Top Bar -->
    <div class="topbar <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
        <div class="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </div>
        <!-- Top Menu -->
        <div class="top-menu">
            <div class="menu-item">
                <a href="#" class="menu-link">Anasayfa</a>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    İşlemler <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-plus-circle"></i> Yeni Üye Ekle
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-edit"></i> İçerik Düzenle
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-tasks"></i> Görev Yönetimi
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-cog"></i> Sistem Ayarları
                    </a>
                </div>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    Raporlar <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-chart-line"></i> Üye İstatistikleri
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-hand-holding-usd"></i> Bağış Raporları
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-calendar-check"></i> Etkinlik Raporları
                    </a>
                </div>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    Yardım <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-book"></i> Kullanım Kılavuzu
                    </a>
                    <a href="sss.php" class="dropdown-item">
                        <i class="fas fa-question-circle"></i> SSS
                    </a>
                    <a href="destekal.php" class="dropdown-item">
                        <i class="fas fa-headset"></i> Destek Al
                    </a>
                </div>
            </div>
        </div>

        <div class="user-info">
            <div class="user-info-content">
                <img src="<?php echo file_exists($profile_image) ? $profile_image : 'https://w7.pngwing.com/pngs/410/405/png-transparent-admin-google-security-settings-redmoon-google-icon-thumbnail.png'; ?>" alt="<?php echo htmlspecialchars($name); ?>">
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($name); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars(getRoleName($admin_role)); ?></span>
                </div>
                <i class="fas fa-chevron-down ms-2"></i>
            </div>
            <div class="user-dropdown">
                <a href="#" class="user-dropdown-item">
                    <i class="fas fa-user"></i>
                    Profil
                </a>
                <a href="ayarlar.php" class="user-dropdown-item">
                    <i class="fas fa-cog"></i>
                    Ayarlar
                </a>
                <a href="#" class="user-dropdown-item">
                    <i class="fas fa-bell"></i>
                    Bildirimler
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="user-dropdown-item text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    Çıkış Yap
                </a>
            </div>
        </div>
    </div>
<!-- Main Content -->
<div class="main-content <?php echo isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : ''; ?>">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <h4 class="mb-0">Üye Yönetimi</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniUyeModal">
            <i class="fas fa-plus-circle me-2"></i>Yeni Üye Ekle
        </button>
    </div>
    <!-- Filter Bar -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" id="searchInput" placeholder="Üye Ara...">
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="uyeDurumFilter">
                        <option value="">Üyelik Durumu</option>
                        <option value="aktif">Aktif</option>
                        <option value="pasif">Pasif</option>
                        <option value="onay-bekliyor">Onay Bekliyor</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="uyeTipFilter">
                        <option value="">Üyelik Tipi</option>
                        <option value="standart">Standart</option>
                        <option value="onursal">Onursal</option>
                        <option value="kurucu">Kurucu</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-primary w-100" id="filterButton">
                        <i class="fas fa-filter me-2"></i>Filtrele
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Stats Cards -->
    <div class="dashboard-stats mb-4">
        <div class="stat-card">
            <i class="fas fa-users mb-2 text-primary"></i>
            <h3>1,250</h3>
            <p>Toplam Üye</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-check mb-2 text-success"></i>
            <h3>1,125</h3>
            <p>Aktif Üye</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-clock mb-2 text-warning"></i>
            <h3>25</h3>
            <p>Onay Bekleyen</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-slash mb-2 text-danger"></i>
            <h3>100</h3>
            <p>Pasif Üye</p>
        </div>
    </div>
    <!-- Main Table Card -->
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0">Üye Listesi</h5>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-cog me-1"></i>İşlemler
                </button>
                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                    <li><a class="dropdown-item" href="#"><i class="fas fa-file-excel me-2"></i>Excel'e Aktar</a></li>
                    <li><a class="dropdown-item" href="#"><i class="fas fa-file-pdf me-2"></i>PDF'e Aktar</a></li>
                    <li><a class="dropdown-item" href="#"><i class="fas fa-print me-2"></i>Yazdır</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#topluMailModal"><i class="fas fa-envelope me-2"></i>Toplu Mail Gönder</a></li>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#topluSmsModal"><i class="fas fa-sms me-2"></i>Toplu SMS Gönder</a></li>
                </ul>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 40px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll">
                                </div>
                            </th>
                            <th style="width: 60px;">ID</th>
                            <th>Ad Soyad</th>
                            <th>E-posta</th>
                            <th>Telefon</th>
                            <th>Üyelik Tarihi</th>
                            <th>Durum</th>
                            <th>Aidat</th>
                            <th style="width: 100px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Üye 1 -->
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="">
                                </div>
                            </td>
                            <td>001</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../system/image/logo-png.png" class="rounded-circle me-2" width="40" height="40" alt="Profil">
                                    <div>
                                        <div class="fw-bold">Ahmet Yılmaz</div>
                                        <small class="text-muted">Kurucu Üye</small>
                                    </div>
                                </div>
                            </td>
                            <td>ahmet.yilmaz@gmail.com</td>
                            <td>0532 123 4567</td>
                            <td>10.05.2019</td>
                            <td><span class="badge bg-success">Aktif</span></td>
                            <td><span class="badge bg-success">Güncel</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        İşlem
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDetayModal"><i class="fas fa-eye me-2"></i>Görüntüle</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDuzenleModal"><i class="fas fa-edit me-2"></i>Düzenle</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i>E-posta Gönder</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#uyeSilModal"><i class="fas fa-trash-alt me-2"></i>Sil</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <!-- Üye 2 -->
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="">
                                </div>
                            </td>
                            <td>002</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../system/image/logo-png.png" class="rounded-circle me-2" width="40" height="40" alt="Profil">
                                    <div>
                                        <div class="fw-bold">Ayşe Demir</div>
                                        <small class="text-muted">Standart Üye</small>
                                    </div>
                                </div>
                            </td>
                            <td>ayse.demir@gmail.com</td>
                            <td>0532 234 5678</td>
                            <td>15.06.2020</td>
                            <td><span class="badge bg-success">Aktif</span></td>
                            <td><span class="badge bg-success">Güncel</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        İşlem
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDetayModal"><i class="fas fa-eye me-2"></i>Görüntüle</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDuzenleModal"><i class="fas fa-edit me-2"></i>Düzenle</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i>E-posta Gönder</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#uyeSilModal"><i class="fas fa-trash-alt me-2"></i>Sil</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <!-- Üye 3 -->
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="">
                                </div>
                            </td>
                            <td>003</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../system/image/logo-png.png" class="rounded-circle me-2" width="40" height="40" alt="Profil">
                                    <div>
                                        <div class="fw-bold">Mehmet Kaya</div>
                                        <small class="text-muted">Standart Üye</small>
                                    </div>
                                </div>
                            </td>
                            <td>mehmet.kaya@gmail.com</td>
                            <td>0532 345 6789</td>
                            <td>20.09.2021</td>
                            <td><span class="badge bg-warning">Onay Bekliyor</span></td>
                            <td><span class="badge bg-secondary">-</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        İşlem
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDetayModal"><i class="fas fa-eye me-2"></i>Görüntüle</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDuzenleModal"><i class="fas fa-edit me-2"></i>Düzenle</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i>E-posta Gönder</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#uyeSilModal"><i class="fas fa-trash-alt me-2"></i>Sil</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <!-- Üye 4 -->
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="">
                                </div>
                            </td>
                            <td>004</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../system/image/logo-png.png" class="rounded-circle me-2" width="40" height="40" alt="Profil">
                                    <div>
                                        <div class="fw-bold">Zeynep Şahin</div>
                                        <small class="text-muted">Onursal Üye</small>
                                    </div>
                                </div>
                            </td>
                            <td>zeynep.sahin@gmail.com</td>
                            <td>0532 456 7890</td>
                            <td>05.03.2020</td>
                            <td><span class="badge bg-success">Aktif</span></td>
                            <td><span class="badge bg-danger">Gecikmiş</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        İşlem
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDetayModal"><i class="fas fa-eye me-2"></i>Görüntüle</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDuzenleModal"><i class="fas fa-edit me-2"></i>Düzenle</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i>E-posta Gönder</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#uyeSilModal"><i class="fas fa-trash-alt me-2"></i>Sil</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <!-- Üye 5 -->
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="">
                                </div>
                            </td>
                            <td>005</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../system/image/logo-png.png" class="rounded-circle me-2" width="40" height="40" alt="Profil">
                                    <div>
                                        <div class="fw-bold">Mustafa Özkan</div>
                                        <small class="text-muted">Standart Üye</small>
                                    </div>
                                </div>
                            </td>
                            <td>mustafa.ozkan@gmail.com</td>
                            <td>0532 567 8901</td>
                            <td>12.07.2021</td>
                            <td><span class="badge bg-danger">Pasif</span></td>
                            <td><span class="badge bg-danger">Gecikmiş</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        İşlem
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDetayModal"><i class="fas fa-eye me-2"></i>Görüntüle</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uyeDuzenleModal"><i class="fas fa-edit me-2"></i>Düzenle</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="fas fa-envelope me-2"></i>E-posta Gönder</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#uyeSilModal"><i class="fas fa-trash-alt me-2"></i>Sil</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white py-3">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-end mb-0">
                    <li class="page-item disabled">
                        <a class="page-link" href="#" tabindex="-1"><i class="fas fa-chevron-left"></i></a>
                    </li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item">
                        <a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
    <!-- Recent Activity -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0">Son Üyelik İşlemleri</h5>
        </div>
        <div class="card-body">
            <div class="activity-timeline">
                <div class="timeline-item">
                    <div class="timeline-dot bg-success">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="d-flex justify-content-between">
                            <h6 class="mb-0">Yeni üye kaydı oluşturuldu</h6>
                            <small class="text-muted">2 saat önce</small>
                        </div>
                        <p class="mb-0">Mehmet Kaya (mehmet.kaya@gmail.com)</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot bg-warning">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="d-flex justify-content-between">
                            <h6 class="mb-0">Üye bilgileri güncellendi</h6>
                            <small class="text-muted">4 saat önce</small>
                        </div>
                        <p class="mb-0">Ayşe Demir (ayse.demir@gmail.com)</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot bg-info">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="d-flex justify-content-between">
                            <h6 class="mb-0">Üyelik onaylandı</h6>
                            <small class="text-muted">Dün</small>
                        </div>
                        <p class="mb-0">Elif Yıldız (elif.yildiz@gmail.com)</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot bg-danger">
                        <i class="fas fa-user-slash"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="d-flex justify-content-between">
                            <h6 class="mb-0">Üyelik pasif duruma alındı</h6>
                            <small class="text-muted">2 gün önce</small>
                        </div>
                        <p class="mb-0">Mustafa Özkan (mustafa.ozkan@gmail.com)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal'lar -->
<!-- Yeni Üye Ekleme Modal -->
<div class="modal fade" id="yeniUyeModal" tabindex="-1" aria-labelledby="yeniUyeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="yeniUyeModalLabel">Yeni Üye Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="yeniUyeForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="ad" class="form-label">Ad <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="ad" required>
                        </div>
                        <div class="col-md-6">
                            <label for="soyad" class="form-label">Soyad <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="soyad" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">E-posta <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="telefon" class="form-label">Telefon <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="telefon" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="dogumTarihi" class="form-label">Doğum Tarihi</label>
                            <input type="date" class="form-control" id="dogumTarihi">
                        </div>
                        <div class="col-md-6">
                            <label for="uyeTipi" class="form-label">Üyelik Tipi <span class="text-danger">*</span></label>
                            <select class="form-select" id="uyeTipi" required>
                                <option value="">Seçiniz</option>
                                <option value="standart">Standart</option>
                                <option value="onursal">Onursal</option>
                                <option value="kurucu">Kurucu</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="adres" class="form-label">Adres</label>
                            <textarea class="form-control" id="adres" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Şifre <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" required>
                        </div>
                        <div class="col-md-6">
                            <label for="passwordConfirm" class="form-label">Şifre (Tekrar) <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="passwordConfirm" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label d-block">Üyelik Durumu</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="uyeDurumu" id="durumAktif" value="aktif" checked>
                                <label class="form-check-label" for="durumAktif">Aktif</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="uyeDurumu" id="durumPasif" value="pasif">
                                <label class="form-check-label" for="durumPasif">Pasif</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="uyeDurumu" id="durumOnay" value="onay">
                                <label class="form-check-label" for="durumOnay">Onay Bekliyor</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="profilFoto" class="form-label">Profil Fotoğrafı</label>
                            <input type="file" class="form-control" id="profilFoto" accept="image/*">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="yeniUyeKaydet">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Toplu Mail Modal -->
<div class="modal fade" id="topluMailModal" tabindex="-1" aria-labelledby="topluMailModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="topluMailModalLabel">Toplu E-posta Gönder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="topluMailForm">
                    <div class="mb-3">
                        <label for="mailKonu" class="form-label">Konu</label>
                        <input type="text" class="form-control" id="mailKonu" required>
                    </div>
                    <div class="mb-3">
                        <label for="mailIcerik" class="form-label">İçerik</label>
                        <textarea class="form-control" id="mailIcerik" rows="6" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Gönderilecek Üyeler</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="mailTumUyeler" checked>
                            <label class="form-check-label" for="mailTumUyeler">
                                Tüm Üyeler
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="mailAktifUyeler">
                            <label class="form-check-label" for="mailAktifUyeler">
                                Sadece Aktif Üyeler
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="mailSeciliUyeler">
                            <label class="form-check-label" for="mailSeciliUyeler">
                                Seçili Üyeler
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="topluMailGonder">Gönder</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar Toggle
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const topbar = document.querySelector('.topbar');
    
    if (document.querySelector('.toggle-sidebar')) {
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            if (sidebar) sidebar.classList.toggle('collapsed');
            if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
            if (topbar) topbar.classList.toggle('sidebar-collapsed');
            
            // Sidebar durumunu cookie'de sakla
            const isSidebarCollapsed = sidebar && sidebar.classList.contains('collapsed');
            document.cookie = `sidebar_collapsed=${isSidebarCollapsed}; path=/; max-age=31536000`;
        });
    }
    
    // Mobil cihazlar için responsive düzenlemeler
    function checkMobileView() {
        if (window.innerWidth <= 992) {
            if (sidebar) sidebar.classList.add('collapsed');
            if (mainContent) mainContent.classList.add('sidebar-collapsed');
            if (topbar) topbar.classList.add('sidebar-collapsed');
            
            // Menü açma/kapama için ek olay dinleyicisi
            const toggleBtn = document.querySelector('.toggle-sidebar');
            if (toggleBtn) {
                // Remove old listeners to avoid duplicates if function called multiple times? 
                // Better to add listener once outside. But here we are inside checkMobileView.
                // Assuming this logic is fine as per original.
            }
        }
    }
    
    // Sayfa yüklendiğinde ve pencere boyutu değiştiğinde kontrol et
    window.addEventListener('load', checkMobileView);
    window.addEventListener('resize', checkMobileView);
    
    // User Dropdown Toggle
    const userInfo = document.querySelector('.user-info');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userInfo && userDropdown) {
        userInfo.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function() {
            userDropdown.classList.remove('show');
        });
    }
    
    // Navigation Active State
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            navItems.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Tema değiştirme
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.body.classList.contains('dark-theme') ? 'light' : 'dark';
            
            // AJAX ile tema tercihini kaydet
            fetch('save_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `theme=${currentTheme}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
    }
    
    // Form İşlemleri
    const yeniUyeKaydetBtn = document.getElementById('yeniUyeKaydet');
    if (yeniUyeKaydetBtn) {
        yeniUyeKaydetBtn.addEventListener('click', function() {
            // Form doğrulama
            const form = document.getElementById('yeniUyeForm');
            if (form && form.checkValidity()) {
                // Form verileri başarıyla doğrulandıysa
                alert('Üye kaydı başarıyla oluşturuldu!');
                // Modal'ı kapat
                const modalEl = document.getElementById('yeniUyeModal');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
            } else if (form) {
                // Form alanlarını doğrula ve hataları göster
                form.reportValidity();
            }
        });
    }
    
    // Select All Checkbox
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        const checkboxes = document.querySelectorAll('tbody .form-check-input');
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        });
    }
    
    // Filter Button
    const filterButton = document.getElementById('filterButton');
    if (filterButton) {
        filterButton.addEventListener('click', function() {
            const searchInput = document.getElementById('searchInput');
            const uyeDurumFilter = document.getElementById('uyeDurumFilter');
            const uyeTipFilter = document.getElementById('uyeTipFilter');
            
            if (!searchInput || !uyeDurumFilter || !uyeTipFilter) return;

            const searchValue = searchInput.value.toLowerCase();
            const durumValue = uyeDurumFilter.value;
            const tipValue = uyeTipFilter.value;
            
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length < 8) return; // Skip if row structure is wrong

                const adSoyad = cells[2].textContent.toLowerCase();
                const durum = cells[6].textContent.toLowerCase();
                const tip = cells[2].querySelector('small') ? cells[2].querySelector('small').textContent.toLowerCase() : '';
                
                const matchesSearch = adSoyad.includes(searchValue);
                const matchesDurum = durumValue === '' || durum.includes(durumValue);
                const matchesTip = tipValue === '' || tip.includes(tipValue);
                
                if (matchesSearch && matchesDurum && matchesTip) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
    
    // Toplu Mail Gönderme
    const topluMailBtn = document.getElementById('topluMailGonder');
    if (topluMailBtn) {
        topluMailBtn.addEventListener('click', function() {
            const form = document.getElementById('topluMailForm');
            if (form && form.checkValidity()) {
                alert('E-postalar başarıyla gönderildi!');
                const modalEl = document.getElementById('topluMailModal');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
            } else if (form) {
                form.reportValidity();
            }
        });
    }
</script>
</body>
</html>