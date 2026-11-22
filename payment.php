<?php
// payment.php — درگاه زرین‌پال

function zarinpalRequest($amount, $desc, $callback) {
    $url = ZARINPAL_SANDBOX
        ? 'https://sandbox.zarinpal.com/pg/v4/payment/request.json'
        : 'https://payment.zarinpal.com/pg/v4/payment/request.json';
    
    $data = array(
        'merchant_id' => ZARINPAL_MERCHANT,
        'amount' => $amount * 10,
        'description' => $desc,
        'callback_url' => $callback,
    );
    
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
    ));
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res;
}

function zarinpalVerify($amount, $authority) {
    $url = ZARINPAL_SANDBOX
        ? 'https://sandbox.zarinpal.com/pg/v4/payment/verify.json'
        : 'https://payment.zarinpal.com/pg/v4/payment/verify.json';
    
    $data = array(
        'merchant_id' => ZARINPAL_MERCHANT,
        'amount' => $amount * 10,
        'authority' => $authority,
    );
    
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
    ));
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res;
}

function zarinpalRedirect($authority) {
    return (ZARINPAL_SANDBOX
        ? 'https://sandbox.zarinpal.com/pg/StartPay/'
        : 'https://payment.zarinpal.com/pg/StartPay/') . $authority;
}