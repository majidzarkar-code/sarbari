<?php
require_once __DIR__ . '/../init.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'روش درخواست نامعتبر است.']);
    exit;
}

$identifier = trim(isset($_POST['identifier']) ? $_POST['identifier'] : '');

if (empty($identifier)) {
    echo json_encode(['status' => 'error', 'message' => 'لطفاً کد ملی یا شماره هوشمند را وارد کنید.']);
    exit;
}

// جستجوی راننده بر اساس کد ملی یا شماره هوشمند
$stmt = $pdo->prepare("SELECT id, full_name, phone, license_plate, national_id, smart_card, city, address, vehicle_category, vehicle_subtype 
                       FROM users 
                       WHERE role='Driver' AND (national_id = ? OR smart_card = ?)");
$stmt->execute(array($identifier, $identifier));
$driver = $stmt->fetch();

if (!$driver) {
    echo json_encode(['status' => 'error', 'message' => 'راننده‌ای با این مشخصات یافت نشد. راننده باید ابتدا در سایت ثبت‌نام کند.']);
    exit;
}

// بررسی تکمیل بودن پروفایل راننده
$isComplete = !empty($driver['city']) 
           && !empty($driver['address']) 
           && !empty($driver['national_id']) 
           && !empty($driver['smart_card']) 
           && !empty($driver['license_plate']) 
           && !empty($driver['vehicle_category']) 
           && !empty($driver['vehicle_subtype']);

if (!$isComplete) {
    echo json_encode(['status' => 'error', 'message' => 'اطلاعات پروفایل این راننده تکمیل نشده است. راننده باید ابتدا پروفایل خود را در سایت تکمیل کند.']);
    exit;
}

echo json_encode(['status' => 'success', 'driver' => $driver]);
exit;