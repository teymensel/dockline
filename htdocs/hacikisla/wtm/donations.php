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
$user = getUserInfo($conn, $username);
$theme = $user['theme'] ?? 'light';
$name = $user['name'] ?? 'Bilinmeyen';
$surname = $user['surname'] ?? 'Bilinmeyen';
$admin_role = $user['admin_role'] ?? 'Bilinmeyen';
$profile_image = $user['profile_image'] ?? 'default-avatar.png';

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
<html lang="tr" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacıkışla Köyü Derneği - Bağış Yönetimi</title>
    <!-- Favicon -->
    <link rel="icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">
    <link rel="shortcut icon" href="<?php echo (isset($basePath) ? $basePath : '') . '/' . ltrim((isset($site['favicon']) ? $site['favicon'] : 'icon.ico'), '/'); ?>" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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
            border-right: 1px solid var(--border-color);
        }
        .sidebar.collapsed {width: var(--sidebar-collapsed-width);}
        .sidebar.collapsed .nav-item span, .sidebar.collapsed .sidebar-header h5 {display: none;}
        .sidebar.collapsed .sidebar-header img {width: 40px;}
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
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
            border-bottom: 1px solid var(--border-color);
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
            padding: calc(var(--topbar-height) + 20px) 25px 25px;
            transition: all var(--transition-speed) ease;
            min-height: 100vh;
        }
        .main-content.sidebar-collapsed {margin-left: var(--sidebar-collapsed-width);}
        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
            overflow: hidden;
            color: var(--text-color);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 20px;
            font-weight: 600;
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
        .table {
            color: var(--text-color);
            border-color: var(--table-border);
        }
        .table-light {
            background-color: var(--table-header-bg);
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
        /* Bağış sayfası özel stilleri */
        .donation-stats {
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
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stat-card .stat-icon {
            font-size: 2rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--text-color);
        }
        .stat-card .stat-label {
            color: var(--gray-medium);
            font-size: 0.9rem;
        }
        .filter-form {
            margin-bottom: 25px;
        }
        .donation-table th {
            white-space: nowrap;
        }
        .donation-table .actions {
            white-space: nowrap;
        }
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        .status-badge.completed {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
        }
        .status-badge.pending {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
        }
        .status-badge.cancelled {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }
        .export-dropdown {
            position: relative;
        }
        .export-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--dropdown-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            min-width: 150px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all var(--transition-speed) ease;
            z-index: 1000;
            margin-top: 10px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .export-dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .export-dropdown-item {
            padding: 10px 15px;
            display: flex;
            align-items: center;
            color: var(--text-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
        }
        .export-dropdown-item:hover {
            background: var(--dropdown-hover);
            color: var(--primary-color);
        }
        .export-dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        @media (max-width: 1200px) {
            .search-bar {display: none;}
        }
        @media (max-width: 992px) {
            .sidebar {transform: translateX(-100%);}
            .sidebar.active {transform: translateX(0);}
            .main-content {margin-left: 0;}
            .topbar {left: 0;}
            .top-menu {display: none;}
            .donation-stats {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }
        @media (max-width: 768px) {
            .donation-stats {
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
        /* Özel stiller buraya */
        .payment-method-icon {
            width: 50px;
            height: 30px;
            object-fit: contain;
            margin-right: 10px;
        }
        .gateway-config {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/system/image/logo-png.png" alt="Dernek Logo">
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
            <a href="members.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Üye Yönetimi</span>
            </a>
            <a href="content_managament.php" class="nav-item">
                <i class="fas fa-newspaper"></i>
                <span>İçerik Yönetimi</span>
            </a>
            <a href="events.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Etkinlikler</span>
            </a>
            <a href="projects.php" class="nav-item">
                <i class="fas fa-project-diagram"></i>
                <span>Projeler</span>
            </a>
            <a href="gallery.php" class="nav-item">
                <i class="fas fa-images"></i>
                <span>Galeri</span>
            </a>
            <a href="" class="nav-item active">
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
    <div class="topbar">
        <div class="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </div>
        <!-- Top Menu -->
        <div class="top-menu">
            <div class="menu-item">
                <a href="index.php" class="menu-link">Anasayfa</a>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    İşlemler <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="members.php?action=add" class="dropdown-item">
                        <i class="fas fa-plus-circle"></i> Yeni Üye Ekle
                    </a>
                    <a href="icerik-yonetimi.php?action=add" class="dropdown-item">
                        <i class="fas fa-edit"></i> İçerik Düzenle
                    </a>
                    <a href="etkinlikler.php?action=add" class="dropdown-item">
                        <i class="fas fa-tasks"></i> Etkinlik Ekle
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="general_settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i> Sistem Ayarları
                    </a>
                </div>
            </div>
            <div class="menu-item dropdown">
                <a href="#" class="menu-link">
                    Yardım <i class="fas fa-chevron-down ms-1"></i>
                </a>
                <div class="menu-dropdown">
                    <a href="kullanim-kilavuzu.php" class="dropdown-item">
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
        <!-- Theme Toggle -->
        <div class="theme-toggle" id="themeToggle">
            <?php if($theme === "dark"): ?>
            <i class="fas fa-sun"></i>
            <?php else: ?>
            <i class="fas fa-moon"></i>
            <?php endif; ?>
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
    <div class="main-content">
        <div class="container-fluid">
            <div class="content-header d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0"><i class="fas fa-hand-holding-heart me-2"></i>Bağış Yönetimi</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Bağışlar</li>
                    </ol>
                </nav>
            </div>
            <!-- Hata ve Başarı Mesajları -->
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <!-- Bağış İstatistikleri -->
            <div class="donation-stats">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-hand-holding-heart"></i></div>
                    <div class="stat-value"><?php echo number_format($stats['total_amount'] ?? 0, 2); ?> ₺</div>
                    <div class="stat-label">Toplam Bağış</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-list"></i></div>
                    <div class="stat-value"><?php echo number_format($stats['total_count'] ?? 0); ?></div>
                    <div class="stat-label">Toplam Bağış Kaydı</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-value">
                        <?php
                        $completed_count = isset($stats['by_status']['completed']) ? $stats['by_status']['completed']['count'] : 0;
                        echo number_format($completed_count);
                        ?>
                    </div>
                    <div class="stat-label">Tamamlanan Bağış</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-value">
                        <?php
                        $pending_count = isset($stats['by_status']['pending']) ? $stats['by_status']['pending']['count'] : 0;
                        echo number_format($pending_count);
                        ?>
                    </div>
                    <div class="stat-label">Bekleyen Bağış</div>
                </div>
            </div>
            <!-- Bağış İşlemleri -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Bağış İşlemleri</h5>
                            <div>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDonationModal">
                                    <i class="fas fa-plus-circle me-2"></i>Yeni Bağış Ekle
                                </button>
                                <div class="btn-group ms-2">
                                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-download me-2"></i>Dışa Aktar
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="exportDropdown">
                                        <li>
                                            <a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'true', 'format' => 'csv'])); ?>">
                                                <i class="fas fa-file-csv me-2"></i>CSV
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'true', 'format' => 'excel'])); ?>">
                                                <i class="fas fa-file-excel me-2"></i>Excel
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'true', 'format' => 'pdf'])); ?>">
                                                <i class="fas fa-file-pdf me-2"></i>PDF
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Filtreler -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filtreler</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="filter-form">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="status" class="form-label">Durum</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">Tümü</option>
                                    <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Tamamlandı</option>
                                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Beklemede</option>
                                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>İptal Edildi</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="date_start" class="form-label">Başlangıç Tarihi</label>
                                <input type="date" class="form-control" id="date_start" name="date_start" value="<?php echo $date_start; ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="date_end" class="form-label">Bitiş Tarihi</label>
                                <input type="date" class="form-control" id="date_end" name="date_end" value="<?php echo $date_end; ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="search" class="form-label">Arama</label>
                                <input type="text" class="form-control" id="search" name="search" placeholder="Bağışçı adı, e-posta..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="limit" class="form-label">Sayfa Başına Kayıt</label>
                                <select class="form-select" id="limit" name="limit">
                                    <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-2"></i>Filtrele
                                </button>
                                <a href="bagislar.php" class="btn btn-secondary">
                                    <i class="fas fa-sync-alt me-2"></i>Sıfırla
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Bağış Listesi -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-list me-2"></i>Bağış Listesi</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover donation-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Bağışçı</th>
                                    <th>Miktar</th>
                                    <th>Ödeme Yöntemi</th>
                                    <th>Tarih</th>
                                    <th>Durum</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($donations->num_rows > 0): ?>
                                    <?php while ($donation = $donations->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $donation['id']; ?></td>
                                            <td>
                                                <?php if (!empty($donation['member_name'])): ?>
                                                    <span class="badge bg-info me-1">Üye</span>
                                                    <?php echo htmlspecialchars($donation['member_name'] . ' ' . $donation['member_surname']); ?>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($donation['donor_name']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo number_format($donation['amount'], 2); ?> ₺</td>
                                            <td><?php echo htmlspecialchars($donation['payment_method']); ?></td>
                                            <td><?php echo date('d.m.Y', strtotime($donation['donation_date'])); ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($donation['status']) {
                                                    case 'completed':
                                                        $status_class = 'completed';
                                                        $status_text = 'Tamamlandı';
                                                        break;
                                                    case 'pending':
                                                        $status_class = 'pending';
                                                        $status_text = 'Beklemede';
                                                        break;
                                                    case 'cancelled':
                                                        $status_class = 'cancelled';
                                                        $status_text = 'İptal Edildi';
                                                        break;
                                                    default:
                                                        $status_class = 'pending';
                                                        $status_text = $donation['status'];
                                                }
                                                ?>
                                                <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                            </td>
                                            <td class="actions">
                                                <button class="btn btn-sm btn-info view-donation" data-bs-toggle="modal" data-bs-target="#viewDonationModal" data-id="<?php echo $donation['id']; ?>" data-donor="<?php echo htmlspecialchars(!empty($donation['member_name']) ? $donation['member_name'] . ' ' . $donation['member_surname'] : $donation['donor_name']); ?>" data-email="<?php echo htmlspecialchars($donation['donor_email']); ?>" data-phone="<?php echo htmlspecialchars($donation['donor_phone']); ?>" data-amount="<?php echo $donation['amount']; ?>" data-method="<?php echo htmlspecialchars($donation['payment_method']); ?>" data-date="<?php echo $donation['donation_date']; ?>" data-notes="<?php echo htmlspecialchars($donation['notes']); ?>" data-status="<?php echo $donation['status']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-warning dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <i class="fas fa-cog"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <button class="dropdown-item update-status" data-id="<?php echo $donation['id']; ?>" data-status="completed">
                                                                <i class="fas fa-check-circle text-success me-2"></i>Tamamlandı
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <button class="dropdown-item update-status" data-id="<?php echo $donation['id']; ?>" data-status="pending">
                                                                <i class="fas fa-clock text-warning me-2"></i>Beklemede
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <button class="dropdown-item update-status" data-id="<?php echo $donation['id']; ?>" data-status="cancelled">
                                                                <i class="fas fa-ban text-danger me-2"></i>İptal Et
                                                            </button>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <button class="dropdown-item text-danger delete-donation" data-id="<?php echo $donation['id']; ?>" data-donor="<?php echo htmlspecialchars(!empty($donation['member_name']) ? $donation['member_name'] . ' ' . $donation['member_surname'] : $donation['donor_name']); ?>">
                                                                <i class="fas fa-trash-alt me-2"></i>Sil
                                                            </button>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Kayıt bulunamadı.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <!-- Sayfalama -->
                    <div class="pagination-container">
                        <div>
                            Toplam <?php echo $total_records; ?> kayıttan <?php echo min(($page - 1) * $limit + 1, $total_records); ?> - <?php echo min($page * $limit, $total_records); ?> arası gösteriliyor
                        </div>
                        <?php if ($total_pages > 1): ?>
                            <ul class="pagination">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }
                                for ($i = $start_page; $i <= $end_page; $i++) {
                                    echo '<li class="page-item ' . ($page == $i ? 'active' : '') . '"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $i])) . '">' . $i . '</a></li>';
                                }
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $total_pages])) . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Ödeme Sistemleri Yönetimi -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title"><i class="fas fa-credit-card me-2"></i> Ödeme Sistemleri</h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?php foreach ($payment_gateways as $gateway): ?>
                            <div class="gateway-config mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="gateway_<?php echo $gateway['name']; ?>"
                                        name="gateways[<?php echo $gateway['name']; ?>][active]"
                                        value="1" <?php echo $gateway['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-bold" for="gateway_<?php echo $gateway['name']; ?>">
                                        <?php echo $gateway['display_name']; ?>
                                    </label>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Görünen Ad</label>
                                    <input type="text" class="form-control"
                                        name="gateways[<?php echo $gateway['name']; ?>][display_name]"
                                        value="<?php echo htmlspecialchars($gateway['display_name']); ?>">
                                </div>
                                <?php if (!empty($gateway['credentials'])): ?>
                                    <h6 class="mt-3">API Bilgileri</h6>
                                    <?php foreach ($gateway['credentials'] as $key => $value): ?>
                                        <div class="mb-2">
                                            <label class="form-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?></label>
                                            <input type="text" class="form-control"
                                                name="gateways[<?php echo $gateway['name']; ?>][credentials][<?php echo $key; ?>]"
                                                value="<?php echo htmlspecialchars($value); ?>">
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" name="update_gateway" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Ayarları Kaydet
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Yeni Bağış Ekleme Modal -->
    <div class="modal fade" id="addDonationModal" tabindex="-1" aria-labelledby="addDonationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDonationModalLabel">Yeni Bağış Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="member_id" class="form-label">Üye Seçimi (Opsiyonel)</label>
                                <select class="form-select" id="member_id" name="member_id">
                                    <option value="">Üye Seçin</option>
                                    <?php foreach ($members as $id => $member_name): ?>
                                        <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($member_name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Bağış yapan kişi üye değilse boş bırakabilirsiniz.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="donor_name" class="form-label">Bağışçı Adı <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="donor_name" name="donor_name" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="donor_email" class="form-label">E-posta</label>
                                <input type="email" class="form-control" id="donor_email" name="donor_email">
                            </div>
                            <div class="col-md-6">
                                <label for="donor_phone" class="form-label">Telefon</label>
                                <input type="text" class="form-control" id="donor_phone" name="donor_phone">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="amount" class="form-label">Bağış Miktarı (₺) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label for="payment_method" class="form-label">Ödeme Yöntemi <span class="text-danger">*</span></label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="">Seçin</option>
                                    <option value="Nakit">Nakit</option>
                                    <option value="Banka Havalesi">Banka Havalesi</option>
                                    <option value="Kredi Kartı">Kredi Kartı</option>
                                    <option value="EFT">EFT</option>
                                    <option value="Diğer">Diğer</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="donation_date" class="form-label">Bağış Tarihi <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="donation_date" name="donation_date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Durum <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="completed">Tamamlandı</option>
                                    <option value="pending">Beklemede</option>
                                    <option value="cancelled">İptal Edildi</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notlar</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="add_donation" class="btn btn-primary">Bağış Ekle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bağış Detayları Modal -->
    <div class="modal fade" id="viewDonationModal" tabindex="-1" aria-labelledby="viewDonationModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewDonationModalLabel">Bağış Detayları</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold">Bağışçı:</label>
                        <p id="view-donor"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">İletişim Bilgileri:</label>
                        <p id="view-contact"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Bağış Miktarı:</label>
                        <p id="view-amount"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Ödeme Yöntemi:</label>
                        <p id="view-method"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Bağış Tarihi:</label>
                        <p id="view-date"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Durum:</label>
                        <p id="view-status"></p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Notlar:</label>
                        <p id="view-notes"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Durum Güncelleme Form -->
    <form id="updateStatusForm" method="POST" style="display: none;">
        <input type="hidden" name="donation_id" id="update_donation_id">
        <input type="hidden" name="new_status" id="update_new_status">
        <input type="hidden" name="update_status" value="1">
    </form>
    
    <!-- Bağış Silme Form -->
    <form id="deleteDonationForm" method="POST" style="display: none;">
        <input type="hidden" name="donation_id" id="delete_donation_id">
        <input type="hidden" name="delete_donation" value="1">
    </form>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Sidebar Toggle
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const topbar = document.querySelector('.topbar');
        document.querySelector('.toggle-sidebar').addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');
            topbar.classList.toggle('sidebar-collapsed');
        });
        // User Dropdown Toggle
        const userInfo = document.querySelector('.user-info');
        const userDropdown = document.querySelector('.user-dropdown');
        userInfo.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
        // Close dropdown when clicking outside
        document.addEventListener('click', function() {
            userDropdown.classList.remove('show');
        });
        // Theme Toggle Button
        document.getElementById('themeToggle').addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            // Send AJAX request to update theme
            fetch('update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `theme=${newTheme}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        });
        // Initialize date pickers
        flatpickr("input[type=date]", {
            dateFormat: "Y-m-d",
            allowInput: true
        });
        // Bağış detaylarını görüntüleme
        document.querySelectorAll('.view-donation').forEach(button => {
            button.addEventListener('click', function() {
                const donor = this.getAttribute('data-donor');
                const email = this.getAttribute('data-email');
                const phone = this.getAttribute('data-phone');
                const amount = this.getAttribute('data-amount');
                const method = this.getAttribute('data-method');
                const date = this.getAttribute('data-date');
                const notes = this.getAttribute('data-notes');
                const status = this.getAttribute('data-status');
                document.getElementById('view-donor').textContent = donor;
                let contactInfo = '';
                if (email) contactInfo += `E-posta: ${email}`;
                if (phone) contactInfo += contactInfo ? `<br>Telefon: ${phone}` : `Telefon: ${phone}`;
                document.getElementById('view-contact').innerHTML = contactInfo || 'Bilgi yok';
                document.getElementById('view-amount').textContent = `${parseFloat(amount).toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ₺`;
                document.getElementById('view-method').textContent = method;
                document.getElementById('view-date').textContent = new Date(date).toLocaleDateString('tr-TR');
                let statusText = '';
                let statusClass = '';
                switch (status) {
                    case 'completed':
                        statusText = 'Tamamlandı';
                        statusClass = 'text-success';
                        break;
                    case 'pending':
                        statusText = 'Beklemede';
                        statusClass = 'text-warning';
                        break;
                    case 'cancelled':
                        statusText = 'İptal Edildi';
                        statusClass = 'text-danger';
                        break;
                    default:
                        statusText = status;
                        statusClass = 'text-secondary';
                }
                document.getElementById('view-status').innerHTML = `<span class="${statusClass}"><i class="fas fa-circle me-1"></i>${statusText}</span>`;
                document.getElementById('view-notes').textContent = notes || 'Not bulunmuyor';
            });
        });
        // Durum güncelleme
        document.querySelectorAll('.update-status').forEach(button => {
            button.addEventListener('click', function() {
                const donationId = this.getAttribute('data-id');
                const newStatus = this.getAttribute('data-status');
                if (confirm('Bağış durumunu değiştirmek istediğinize emin misiniz?')) {
                    document.getElementById('update_donation_id').value = donationId;
                    document.getElementById('update_new_status').value = newStatus;
                    document.getElementById('updateStatusForm').submit();
                }
            });
        });
        // Bağış silme
        document.querySelectorAll('.delete-donation').forEach(button => {
            button.addEventListener('click', function() {
                const donationId = this.getAttribute('data-id');
                const donor = this.getAttribute('data-donor');
                if (confirm(`"${donor}" tarafından yapılan bağışı silmek istediğinize emin misiniz? Bu işlem geri alınamaz.`)) {
                    document.getElementById('delete_donation_id').value = donationId;
                    document.getElementById('deleteDonationForm').submit();
                }
            });
        });
        // Üye seçildiğinde bağışçı adını otomatik doldurma
        document.getElementById('member_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value !== '') {
                document.getElementById('donor_name').value = selectedOption.text;
            }
        });
    </script>
    <script>
        // Ödeme işlemleri için JavaScript kodları
        function initPayment(gateway, donationId) {
            if (gateway === 'paytr') {
                // PayTR ödeme formunu göster
                document.getElementById('paytr-payment-form').submit();
            } else if (gateway === 'iyzico') {
                // Iyzico ödeme formunu göster
                alert('Iyzico ödeme işlemi başlatılacak');
            }
        }
    </script>
    

</body>
</html>