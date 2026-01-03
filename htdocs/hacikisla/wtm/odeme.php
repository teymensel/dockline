<?php
// Ensure no whitespace or output before session_start
ob_start(); // Start output buffering to prevent "headers already sent" errors
include('../database.php');
require_once 'config.php';
date_default_timezone_set('Europe/Istanbul');
session_start();

// Ödeme bilgilerini al
$donation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$payment_method = isset($_GET['method']) ? $_GET['method'] : '';


// Tema ayarlarını al
$theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';

// Ödeme işlemi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["complete_payment"])) {
        processPayment($conn, $donation_id, $_POST);
    }
}

// Banka bilgilerini getir
$bank_accounts = getBankAccounts($conn);

// Ödeme yöntemlerini getir
$payment_gateways = getActivePaymentGateways($conn);

/**
 * Fonksiyonlar
 */
function getDonationById($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM donations WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getBankAccounts($conn) {
    $accounts = [];
    $result = $conn->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY display_order");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $accounts[] = $row;
        }
    }
    
    // Eğer veritabanında banka hesapları yoksa varsayılan hesaplar
    if (empty($accounts)) {
        $accounts = [
            [
                'bank_name' => 'Ziraat Bankası',
                'account_name' => 'Hacıkışla Köyü Derneği',
                'iban' => 'TR12 3456 7890 1234 5678 9012 34',
                'branch_code' => '123',
                'account_number' => '12345678',
                'currency' => 'TRY'
            ],
            [
                'bank_name' => 'İş Bankası',
                'account_name' => 'Hacıkışla Köyü Derneği',
                'iban' => 'TR98 7654 3210 9876 5432 1098 76',
                'branch_code' => '456',
                'account_number' => '87654321',
                'currency' => 'TRY'
            ],
            [
                'bank_name' => 'Garanti Bankası',
                'account_name' => 'Hacıkışla Köyü Derneği',
                'iban' => 'TR45 6789 0123 4567 8901 2345 67',
                'branch_code' => '789',
                'account_number' => '56781234',
                'currency' => 'TRY'
            ]
        ];
    }
    
    return $accounts;
}

function getActivePaymentGateways($conn) {
    $gateways = [];
    $result = $conn->query("SELECT * FROM payment_gateways WHERE is_active = 1 ORDER BY display_order");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['credentials'] = !empty($row['credentials']) ? json_decode($row['credentials'], true) : [];
            $gateways[$row['name']] = $row;
        }
    }
    return $gateways;
}

function processPayment($conn, $donation_id, $post_data) {
    $payment_method = $post_data['payment_method'] ?? '';
    
    try {
        // Ödeme yöntemine göre işlem yap
        switch ($payment_method) {
            case 'bank_transfer':
                // Havale/EFT işlemi
                $bank_id = $post_data['bank_id'] ?? '';
                $reference = $post_data['reference'] ?? '';
                
                // Bağış durumunu güncelle
                $stmt = $conn->prepare("UPDATE donations SET 
                    payment_method = 'Banka Havalesi',
                    payment_status = 'pending',
                    status = 'pending',
                    reference_code = ?,
                    bank_id = ?,
                    updated_at = NOW()
                    WHERE id = ?");
                $stmt->bind_param("sii", $reference, $bank_id, $donation_id);
                $stmt->execute();
                
                $_SESSION['success_message'] = "Banka havalesi bilgileriniz kaydedildi. Ödemeniz onaylandıktan sonra bağışınız tamamlanacaktır.";
                header("Location: donation_success.php?id=" . $donation_id);
                exit;
                
            case 'credit_card':
                // Kredi kartı işlemi
                // Burada PayTR veya Iyzico gibi ödeme sistemlerine yönlendirme yapılabilir
                $gateway = $post_data['gateway'] ?? '';
                
                if ($gateway == 'paytr') {
                    // PayTR işlemi
                    initPayTRPayment($conn, $donation_id);
                } elseif ($gateway == 'iyzico') {
                    // Iyzico işlemi
                    initIyzicoPayment($conn, $donation_id);
                } else {
                    throw new Exception("Geçersiz ödeme ağ geçidi.");
                }
                break;
                
            case 'cash':
                // Nakit ödeme
                $stmt = $conn->prepare("UPDATE donations SET 
                    payment_method = 'Nakit',
                    payment_status = 'completed',
                    status = 'completed',
                    updated_at = NOW()
                    WHERE id = ?");
                $stmt->bind_param("i", $donation_id);
                $stmt->execute();
                
                $_SESSION['success_message'] = "Nakit bağışınız için teşekkür ederiz.";
                header("Location: donation_success.php?id=" . $donation_id);
                exit;
                
            default:
                throw new Exception("Geçersiz ödeme yöntemi.");
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Ödeme işlemi sırasında bir hata oluştu: " . $e->getMessage();
        header("Location: odeme.php?id=" . $donation_id . "&method=" . $payment_method);
        exit;
    }
}

function initPayTRPayment($conn, $donation_id) {
    // PayTR ödeme işlemini başlat
    $donation = getDonationById($conn, $donation_id);
    $gateway = getPaymentGatewayByName($conn, 'paytr');
    
    if (!$gateway || empty($gateway['credentials'])) {
        throw new Exception("PayTR ödeme ağ geçidi yapılandırması bulunamadı.");
    }
    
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
        'user_address' => $donation['donor_address'] ?? 'Adres bilgisi yok',
        'user_phone' => $donation['donor_phone'] ?? 'Telefon bilgisi yok',
        'merchant_ok_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/donation_success.php',
        'merchant_fail_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/donation_failed.php',
        'test_mode' => $gateway['credentials']['test_mode'] ?? '0',
        'debug_on' => $gateway['credentials']['debug_mode'] ?? '0',
        'timeout_limit' => '30',
        'no_installment' => '0',
        'max_installment' => '0',
        'paytr_token' => $token
    ];
    
    // Bağış durumunu güncelle
    $stmt = $conn->prepare("UPDATE donations SET 
        payment_method = 'Kredi Kartı',
        payment_gateway = 'paytr',
        payment_status = 'pending',
        status = 'pending',
        updated_at = NOW()
        WHERE id = ?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();
    
    // PayTR ödeme formuna yönlendir
    header("Location: paytr_payment.php");
    exit;
}

function initIyzicoPayment($conn, $donation_id) {
    // Iyzico ödeme işlemini başlat
    $donation = getDonationById($conn, $donation_id);
    $gateway = getPaymentGatewayByName($conn, 'iyzico');
    
    if (!$gateway || empty($gateway['credentials'])) {
        throw new Exception("Iyzico ödeme ağ geçidi yapılandırması bulunamadı.");
    }
    
    // Bağış durumunu güncelle
    $stmt = $conn->prepare("UPDATE donations SET 
        payment_method = 'Kredi Kartı',
        payment_gateway = 'iyzico',
        payment_status = 'pending',
        status = 'pending',
        updated_at = NOW()
        WHERE id = ?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();
    
    // Iyzico ödeme formuna yönlendir
    header("Location: iyzico_payment.php?id=" . $donation_id);
    exit;
}

function getPaymentGatewayByName($conn, $name) {
    $stmt = $conn->prepare("SELECT * FROM payment_gateways WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();
    $gateway = $result->fetch_assoc();
    
    if ($gateway) {
        $gateway['credentials'] = !empty($gateway['credentials']) ? json_decode($gateway['credentials'], true) : [];
    }
    
    return $gateway;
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
    <title>Hacıkışla Köyü Derneği - Bağış Ödeme</title>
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
            <?php endif; ?>
            --border-radius: 12px;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        * {margin: 0; padding: 0; box-sizing: border-box;}
        
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: var(--body-bg);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            background-color: var(--card-bg);
            box-shadow: var(--box-shadow);
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .header .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .logo {
            display: flex;
            align-items: center;
        }
        
        .logo img {
            height: 50px;
            margin-right: 1rem;
        }
        
        .logo h1 {
            font-size: 1.5rem;
            margin: 0;
            color: var(--text-color);
        }
        
        .main-content {
            flex: 1;
            padding: 2rem 0;
        }
        
        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .payment-summary {
            background-color: rgba(67, 97, 238, 0.05);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .payment-summary h3 {
            margin-bottom: 1rem;
            font-size: 1.25rem;
            color: var(--primary-color);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }
        
        .summary-item.total {
            font-weight: 700;
            font-size: 1.25rem;
            border-top: 1px solid var(--border-color);
            padding-top: 0.75rem;
            margin-top: 0.75rem;
        }
        
        .payment-methods {
            margin-bottom: 2rem;
        }
        
        .payment-method-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .payment-method-option {
            flex: 1;
            min-width: 200px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.25rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .payment-method-option:hover {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .payment-method-option.active {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.1);
        }
        
        .payment-method-option i {
            font-size: 2rem;
            margin-bottom: 0.75rem;
            color: var(--primary-color);
        }
        
        .payment-method-option h4 {
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .payment-method-option p {
            font-size: 0.9rem;
            color: var(--gray-medium);
            margin-bottom: 0;
        }
        
        .payment-form {
            display: none;
        }
        
        .payment-form.active {
            display: block;
        }
        
        .bank-accounts {
            margin-top: 1.5rem;
        }
        
        .bank-account-card {
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .bank-account-card:hover {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .bank-account-card.selected {
            border-color: var(--primary-color);
            background-color: rgba(67, 97, 238, 0.1);
        }
        
        .bank-account-card .bank-logo {
            width: 120px;
            height: 40px;
            object-fit: contain;
            margin-bottom: 1rem;
        }
        
        .bank-account-card .bank-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        
        .bank-account-card .account-details {
            margin-bottom: 0.5rem;
        }
        
        .bank-account-card .iban {
            font-family: monospace;
            font-size: 1.1rem;
            background-color: rgba(67, 97, 238, 0.1);
            padding: 0.5rem;
            border-radius: 0.5rem;
            margin: 0.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bank-account-card .iban .copy-btn {
            background: none;
            border: none;
            color: var(--primary-color);
            cursor: pointer;
            font-size: 1rem;
            padding: 0.25rem;
            border-radius: 0.25rem;
            transition: all 0.2s ease;
        }
        
        .bank-account-card .iban .copy-btn:hover {
            background-color: rgba(67, 97, 238, 0.2);
        }
        
        .credit-card-form {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .card-input {
            margin-bottom: 1.5rem;
        }
        
        .card-input label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .card-input input, .card-input select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--input-border);
            border-radius: var(--border-radius);
            background-color: var(--input-bg);
            color: var(--input-color);
            font-size: 1rem;
        }
        
        .card-input input:focus, .card-input select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
        }
        
        .card-row {
            display: flex;
            gap: 1rem;
        }
        
        .card-row .card-input {
            flex: 1;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border: 1px solid var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-color);
        }
        
        .btn-outline:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-block {
            display: block;
            width: 100%;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background-color: rgba(76, 201, 240, 0.1);
            border: 1px solid rgba(76, 201, 240, 0.3);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: var(--danger-color);
        }
        
        .footer {
            background-color: var(--card-bg);
            padding: 2rem 0;
            border-top: 1px solid var(--border-color);
            text-align: center;
        }
        
        .footer p {
            margin-bottom: 0;
            color: var(--gray-medium);
        }
        
        .secure-payment {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 1rem;
        }
        
        .secure-payment i {
            color: var(--success-color);
            margin-right: 0.5rem;
        }
        
        .secure-payment span {
            font-size: 0.9rem;
            color: var(--gray-medium);
        }
        
        .payment-icons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .payment-icons img {
            height: 30px;
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }
        
        .payment-icons img:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .payment-method-selector {
                flex-direction: column;
            }
            
            .card-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <img src="/system/image/logo-png.png" alt="Hacıkışla Köyü Derneği Logo">
                <h1>Hacıkışla Köyü Derneği</h1>
            </div>
            <div class="secure-payment">
                <i class="fas fa-lock"></i>
                <span>Güvenli Ödeme</span>
            </div>
        </div>
    </header>
    
    <main class="main-content">
        <div class="container">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h2>Ödeme Bilgileri</h2>
                        </div>
                        <div class="card-body">
                            <div class="payment-methods">
                                <h3>Ödeme Yöntemi Seçin</h3>
                                <div class="payment-method-selector">
                                    <div class="payment-method-option <?php echo ($payment_method == 'bank_transfer') ? 'active' : ''; ?>" data-method="bank_transfer">
                                        <i class="fas fa-university"></i>
                                        <h4>Havale / EFT</h4>
                                        <p>Banka hesaplarımıza havale veya EFT yaparak bağışta bulunabilirsiniz.</p>
                                    </div>
                                    <div class="payment-method-option <?php echo ($payment_method == 'credit_card') ? 'active' : ''; ?>" data-method="credit_card">
                                        <i class="fas fa-credit-card"></i>
                                        <h4>Kredi Kartı</h4>
                                        <p>Kredi kartınızla güvenli bir şekilde bağışta bulunabilirsiniz.</p>
                                    </div>
                                    <div class="payment-method-option <?php echo ($payment_method == 'cash') ? 'active' : ''; ?>" data-method="cash">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <h4>Nakit</h4>
                                        <p>Dernek merkezimize gelerek nakit bağışta bulunabilirsiniz.</p>
                                    </div>
                                </div>
                                
                                <!-- Havale / EFT Formu -->
                                <div class="payment-form <?php echo ($payment_method == 'bank_transfer') ? 'active' : ''; ?>" id="bank_transfer_form">
                                    <form method="POST" action="">
                                        <input type="hidden" name="payment_method" value="bank_transfer">
                                        
                                        <h4>Banka Hesap Bilgilerimiz</h4>
                                        <p>Aşağıdaki banka hesaplarından birine havale/EFT yaparak bağışınızı tamamlayabilirsiniz.</p>
                                        
                                        <div class="bank-accounts">
                                            <?php foreach ($bank_accounts as $index => $account): ?>
                                                <div class="bank-account-card" data-bank-id="<?php echo $account['id'] ?? $index; ?>">
                                                    <?php if (!empty($account['logo'])): ?>
                                                        <img src="<?php echo htmlspecialchars($account['logo']); ?>" alt="<?php echo htmlspecialchars($account['bank_name']); ?>" class="bank-logo">
                                                    <?php else: ?>
                                                        <div class="bank-name"><?php echo htmlspecialchars($account['bank_name']); ?></div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="account-details">
                                                        <div><strong>Hesap Sahibi:</strong> <?php echo htmlspecialchars($account['account_name']); ?></div>
                                                        <?php if (!empty($account['branch_code'])): ?>
                                                            <div><strong>Şube Kodu:</strong> <?php echo htmlspecialchars($account['branch_code']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($account['account_number'])): ?>
                                                            <div><strong>Hesap No:</strong> <?php echo htmlspecialchars($account['account_number']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="iban">
                                                        <span><?php echo htmlspecialchars($account['iban']); ?></span>
                                                        <button type="button" class="copy-btn" data-clipboard-text="<?php echo htmlspecialchars($account['iban']); ?>">
                                                            <i class="fas fa-copy"></i>
                                                        </button>
                                                    </div>
                                                    
                                                    <?php if (!empty($account['currency']) && $account['currency'] != 'TRY'): ?>
                                                        <div class="currency"><strong>Para Birimi:</strong> <?php echo htmlspecialchars($account['currency']); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <div class="mt-4">
                                            <div class="mb-3">
                                                <label for="reference" class="form-label">Havale/EFT Referans Kodu</label>
                                                <input type="text" class="form-control" id="reference" name="reference" placeholder="Havale yaparken kullandığınız referans kodu">
                                                <div class="form-text">Havale/EFT işleminizi takip edebilmemiz için referans kodunu giriniz.</div>
                                            </div>
                                            
                                            <input type="hidden" name="bank_id" id="selected_bank_id" value="">
                                            
                                            <div class="d-grid gap-2">
                                                <button type="submit" name="complete_payment" class="btn btn-primary btn-block">Bağışı Tamamla</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- Kredi Kartı Formu -->
                                <div class="payment-form <?php echo ($payment_method == 'credit_card') ? 'active' : ''; ?>" id="credit_card_form">
                                    <form method="POST" action="" class="credit-card-form">
                                        <input type="hidden" name="payment_method" value="credit_card">
                                        
                                        <h4>Ödeme Ağ Geçidi Seçin</h4>
                                        <div class="mb-4">
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="gateway" id="gateway_paytr" value="paytr" checked>
                                                <label class="form-check-label" for="gateway_paytr">
                                                    <img src="https://www.paytr.com/wp-content/uploads/logo.svg" alt="PayTR" height="30">
                                                </label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="gateway" id="gateway_iyzico" value="iyzico">
                                                <label class="form-check-label" for="gateway_iyzico">
                                                    <img src="https://www.iyzico.com/assets/images/content/logo.svg" alt="Iyzico" height="30">
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <p class="mb-4">Kredi kartı bilgileriniz, seçtiğiniz güvenli ödeme altyapısı üzerinden işlenecektir. Kart bilgileriniz sistemimizde saklanmaz.</p>
                                        
                                        <div class="d-grid gap-2">
                                            <button type="submit" name="complete_payment" class="btn btn-primary btn-block">Ödeme Sayfasına Git</button>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- Nakit Formu -->
                                <div class="payment-form <?php echo ($payment_method == 'cash') ? 'active' : ''; ?>" id="cash_form">
                                    <form method="POST" action="">
                                        <input type="hidden" name="payment_method" value="cash">
                                        
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i> Nakit bağışlarınız için dernek merkezimize gelebilirsiniz.
                                        </div>
                                        
                                        <div class="mb-4">
                                            <h5>Dernek Merkezi Adresimiz:</h5>
                                            <p>
                                                Hacıkışla Köyü Derneği<br>
                                                Hacıkışla Köyü, No: 123<br>
                                                Merkez / Sivas<br>
                                                Tel: (0346) 123 45 67
                                            </p>
                                            <p>Çalışma Saatleri: Hafta içi 09:00 - 17:00</p>
                                        </div>
                                        
                                        <div class="d-grid gap-2">
                                            <button type="submit" name="complete_payment" class="btn btn-primary btn-block">Nakit Bağışı Onayla</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h3>Bağış Özeti</h3>
                        </div>
                        <div class="card-body">
                            <div class="payment-summary">
                                <div class="summary-item">
                                    <span>Bağış Tutarı:</span>
                                    <span><?php echo number_format($donation['amount'], 2); ?> ₺</span>
                                </div>
                                
                                <?php if (!empty($donation['donor_name'])): ?>
                                <div class="summary-item">
                                    <span>Bağışçı:</span>
                                    <span><?php echo htmlspecialchars($donation['donor_name']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="summary-item">
                                    <span>Bağış Tarihi:</span>
                                    <span><?php echo date('d.m.Y', strtotime($donation['donation_date'])); ?></span>
                                </div>
                                
                                <div class="summary-item total">
                                    <span>Toplam:</span>
                                    <span><?php echo number_format($donation['amount'], 2); ?> ₺</span>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h5>Bağışınız Nereye Gidiyor?</h5>
                                <p>Hacıkışla Köyü Derneği olarak, bağışlarınızı köyümüzün gelişimi, altyapı çalışmaları, eğitim destekleri ve sosyal yardım projeleri için kullanıyoruz.</p>
                            </div>
                            
                            <div class="secure-payment mb-3">
                                <i class="fas fa-shield-alt me-2"></i>
                                <span>Tüm ödemeleriniz 256-bit SSL ile şifrelenerek korunmaktadır.</span>
                            </div>
                            
                            <div class="payment-icons">
                                <img src="https://cdn.pixabay.com/photo/2015/05/26/09/37/paypal-784404_1280.png" alt="PayPal">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/2560px-Visa_Inc._logo.svg.png" alt="Visa">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1280px-Mastercard-logo.svg.png" alt="Mastercard">
                                <img src="https://www.paytr.com/wp-content/uploads/2020/05/paytr-logo.svg" alt="PayTR">
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>Yardım ve Destek</h3>
                        </div>
                        <div class="card-body">
                            <p>Bağış işleminizle ilgili herhangi bir sorunuz veya sorununuz varsa, lütfen bizimle iletişime geçin:</p>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-phone me-2"></i> (0346) 123 45 67</li>
                                <li><i class="fas fa-envelope me-2"></i> bagis@hacikisla.org</li>
                                <li><i class="fas fa-clock me-2"></i> Hafta içi 09:00 - 17:00</li>
                            </ul>
                            <a href="iletisim.php" class="btn btn-outline w-100 mt-3">İletişim Formu</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Hacıkışla Köyü Derneği. Tüm hakları saklıdır.</p>
            <div class="mt-2">
                <a href="gizlilik-politikasi.php" class="text-muted me-3">Gizlilik Politikası</a>
                <a href="kullanim-kosullari.php" class="text-muted me-3">Kullanım Koşulları</a>
                <a href="iletisim.php" class="text-muted">İletişim</a>
            </div>
        </div>
    </footer>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.8/clipboard.min.js"></script>
    <script>
        // Ödeme yöntemi seçimi
        const paymentOptions = document.querySelectorAll('.payment-method-option');
        const paymentForms = document.querySelectorAll('.payment-form');
        
        paymentOptions.forEach(option => {
            option.addEventListener('click', function() {
                const method = this.getAttribute('data-method');
                
                // Aktif sınıfını kaldır
                paymentOptions.forEach(opt => opt.classList.remove('active'));
                paymentForms.forEach(form => form.classList.remove('active'));
                
                // Seçilen yöntemi aktif yap
                this.classList.add('active');
                document.getElementById(method + '_form').classList.add('active');
                
                // URL'yi güncelle
                const url = new URL(window.location.href);
                url.searchParams.set('method', method);
                window.history.replaceState({}, '', url);
            });
        });
        
        // Banka hesabı seçimi
        const bankCards = document.querySelectorAll('.bank-account-card');
        const selectedBankInput = document.getElementById('selected_bank_id');
        
        bankCards.forEach(card => {
            card.addEventListener('click', function() {
                // Aktif sınıfını kaldır
                bankCards.forEach(c => c.classList.remove('selected'));
                
                // Seçilen bankayı aktif yap
                this.classList.add('selected');
                
                // Seçilen banka ID'sini form'a ekle
                const bankId = this.getAttribute('data-bank-id');
                selectedBankInput.value = bankId;
            });
        });
        
        // İlk banka hesabını varsayılan olarak seç
        if (bankCards.length > 0) {
            bankCards[0].click();
        }
        
        // IBAN kopyalama
        const clipboard = new ClipboardJS('.copy-btn');
        
        clipboard.on('success', function(e) {
            const button = e.trigger;
            const originalIcon = button.innerHTML;
            
            // Kopyalandı ikonunu göster
            button.innerHTML = '<i class="fas fa-check"></i>';
            
            // 2 saniye sonra orijinal ikona geri dön
            setTimeout(() => {
                button.innerHTML = originalIcon;
            }, 2000);
            
            e.clearSelection();
        });
        
        // Kredi kartı form validasyonu
        const creditCardForm = document.querySelector('.credit-card-form');
        if (creditCardForm) {
            creditCardForm.addEventListener('submit', function(e) {
                // Form validasyonu burada yapılabilir
                // Örnek: Kart numarası kontrolü, son kullanma tarihi kontrolü, vb.
            });
        }
    </script>
</body>
</html>