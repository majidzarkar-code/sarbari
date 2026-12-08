<?php
// sms.php — ارسال پیامک (حالت تست: ذخیره در فایل)
if (!defined('APP_ACCESS')) { die('دسترسی غیرمجاز'); }
function sendSMS($phone, $message) {
    $dir = __DIR__ . '/logs';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/sms.log',
        date('Y-m-d H:i:s') . " | To: $phone | Msg: $message" . PHP_EOL, FILE_APPEND);
    
    /* ============ اتصال به سرویس واقعی (کاوه‌نگار) ============
    $apiKey = 'YOUR_API_KEY';
    $url = "https://api.kavenegar.com/v1/{$apiKey}/sms/send.json";
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(array(
            'receptor' => $phone, 'message' => $message, 'sender' => '10004346'
        )),
        CURLOPT_SSL_VERIFYPEER => false,
    ));
    curl_exec($ch);
    curl_close($ch);
    */
    
    return true;
}