<?php
// Hata raporlamasını kapat (JSON çıktısını bozmasın diye)
error_reporting(0);
ini_set('display_errors', 0);

// JSON başlığı
header('Content-Type: application/json');

try {
    // Session kontrolü
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    // Kullanıcı bilgileri al (Dummy veya Session'dan)
    $user_email = "ahmet@example.com";
    $user_name = "Ahmet Yılmaz";
    $user_address = "İstanbul, Türkiye";
    $user_phone = "05551234567";

    // Ödeme bilgileri
    $payment_amount = 150 * 100; // 150 TL (Kuruş cinsinden)
    $merchant_oid = time() . rand(100, 999); // Sipariş numarası
    $user_basket = base64_encode(json_encode(array(
        array("2026 Yılı Aidatı", "150.00", 1)
    )));

    // PayTR API Bilgileri
    $merchant_id = '';
    $merchant_key = '';
    $merchant_salt = '';

    // Diğer ayarlar
    $debug_on = 1;
    $test_mode = 1; 
    $no_installment = 0; 
    $max_installment = 0; 
    $currency = "TL";

    // Bildirim URL'leri
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    $script_path = str_replace('/dashboard/paytr_token.php', '', $_SERVER['SCRIPT_NAME']); 
    $merchant_ok_url = $base_url . $script_path . "/dashboard/payment_success.php";
    $merchant_fail_url = $base_url . $script_path . "/dashboard/payment_fail.php";

    $timeout_limit = 30;
    
    // IP Adresi Tespiti (Örnek koddan alındı)
    if( isset( $_SERVER["HTTP_CLIENT_IP"] ) ) {
		$ip = $_SERVER["HTTP_CLIENT_IP"];
	} elseif( isset( $_SERVER["HTTP_X_FORWARDED_FOR"] ) ) {
		$ip = $_SERVER["HTTP_X_FORWARDED_FOR"];
	} else {
		$ip = $_SERVER["REMOTE_ADDR"];
	}
    $user_ip = $ip;

    // Hash oluşturma
    $hash_str = $merchant_id . $user_ip . $merchant_oid . $user_email . $payment_amount . $user_basket . $no_installment . $max_installment . $currency . $test_mode;
    $paytr_token = base64_encode(hash_hmac('sha256', $hash_str . $merchant_salt, $merchant_key, true));

    // POST verileri
    $post_vals = array(
        'merchant_id' => $merchant_id,
        'user_ip' => $user_ip,
        'merchant_oid' => $merchant_oid,
        'email' => $user_email,
        'payment_amount' => $payment_amount,
        'paytr_token' => $paytr_token,
        'user_basket' => $user_basket,
        'debug_on' => $debug_on,
        'no_installment' => $no_installment,
        'max_installment' => $max_installment,
        'user_name' => $user_name,
        'user_address' => $user_address,
        'user_phone' => $user_phone,
        'merchant_ok_url' => $merchant_ok_url,
        'merchant_fail_url' => $merchant_fail_url,
        'timeout_limit' => $timeout_limit,
        'currency' => $currency,
        'test_mode' => $test_mode
    );

    // API'ye istek gönder
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://www.paytr.com/odeme/api/get-token");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_vals);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); 

    $result = @curl_exec($ch);

    if (curl_errno($ch)) {
        echo json_encode(['status' => 'error', 'message' => 'CURL Hatası: ' . curl_error($ch)]);
        curl_close($ch);
        exit;
    }

    curl_close($ch);

    $result_json = json_decode($result, 1);

    if (json_last_error() !== JSON_ERROR_NONE) {
         echo json_encode(['status' => 'error', 'message' => 'PayTR Yanıtı Geçersiz: ' . $result]);
         exit;
    }

    if ($result_json['status'] == 'success') {
        echo json_encode(['status' => 'success', 'token' => $result_json['token']]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'PayTR Hatası: ' . ($result_json['reason'] ?? 'Bilinmeyen hata')]);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Sistem Hatası: ' . $e->getMessage()]);
}
?>