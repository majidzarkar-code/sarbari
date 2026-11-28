<?php
require_once __DIR__ . '/../init.php';
requireLogin(); // فقط کاربران لاگین‌شده می‌توانند از این سرویس استفاده کنند

header('Content-Type: application/json; charset=utf-8');

$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

if ($lat === null || $lng === null) {
    echo json_encode(['status' => 'error', 'message' => 'مختصات نامعتبر است.']);
    exit;
}

// آدرس‌دهی معکوس از طریق سرور (بدون مشکل فیلترشکن)
$url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={$lat}&lon={$lng}&accept-language=fa";

// استفاده از cURL (باید در XAMPP فعال باشد)
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Nominatim نیاز به یک User-Agent دارد، در غیر این صورت درخواست را رد می‌کند
curl_setopt($ch, CURLOPT_USERAGENT, 'SarbariApp/1.0 (admin@sarbari.ir)');
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // برای جلوگیری از خطای SSL در لوکال‌هاست
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// اگر cURL کار نکرد، از روش جایگزین استفاده می‌کنیم
if ($http_code !== 200 || !$response) {
    $context = stream_context_create([
        'http' => [
            'header' => "User-Agent: SarbariApp/1.0 (admin@sarbari.ir)\r\n",
            'timeout' => 10
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
    ]);
    $response = @file_get_contents($url, false, $context);
    
    if (!$response) {
        echo json_encode(['status' => 'error', 'message' => 'ارتباط با سرور نقشه برقرار نشد.']);
        exit;
    }
}

$data = json_decode($response, true);

if (!$data || !isset($data['address'])) {
    echo json_encode(['status' => 'error', 'message' => 'آدرسی برای این مختصات یافت نشد.']);
    exit;
}

$addr = $data['address'];

// استخراج شهر (بر اساس ساختار داده‌های ایران)
$city = $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['county'] ?? $addr['state'] ?? '';

// ساخت یک آدرس خوانا و مرتب
$parts = [];
if (!empty($addr['state'])) $parts[] = $addr['state'];
if (!empty($addr['county']) && $addr['county'] !== $city) $parts[] = $addr['county'];
if (!empty($addr['city'])) $parts[] = $addr['city'];
if (!empty($addr['town'])) $parts[] = $addr['town'];
if (!empty($addr['village'])) $parts[] = $addr['village'];
if (!empty($addr['suburb'])) $parts[] = $addr['suburb'];
if (!empty($addr['road'])) $parts[] = $addr['road'];

$addressString = implode('، ', $parts);

if (empty($addressString)) {
    $addressString = $data['display_name'];
}

echo json_encode([
    'status' => 'success',
    'city' => $city,
    'address' => $addressString
]);
exit;