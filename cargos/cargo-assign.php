<?php
require_once __DIR__ . '/../init.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/dashboard.php');

$cargoId = (int)(isset($_POST['cargo_id']) ? $_POST['cargo_id'] : 0);
$driverId = (int)(isset($_POST['driver_id']) ? $_POST['driver_id'] : 0);
$status = isset($_POST['status']) ? $_POST['status'] : 'Active';

// دریافت فیلدهای بارنامه از POST
$truck_plate = trim(isset($_POST['waybill_truck_plate']) ? $_POST['waybill_truck_plate'] : '');
$national_id = trim(isset($_POST['waybill_driver_national_id']) ? $_POST['waybill_driver_national_id'] : '');
$smart_card = trim(isset($_POST['waybill_smart_card']) ? $_POST['waybill_smart_card'] : '');

$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($cargoId));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$canAssign = in_array($user['role'], array('Admin','FreightCompany', 'CargoOwner'));
$isDriver = $user['role'] === 'Driver' && $cargo['assigned_driver_id'] == $user['id'];

// بررسی محدودیت‌های راننده (فقط اگر راننده جدیدی انتخاب شده باشد)
if ($driverId && $driverId != $cargo['assigned_driver_id']) {
    $limitError = checkDriverCargoLimits($pdo, $driverId);
    if ($limitError) {
        flash('error', $limitError);
        redirect('./cargo-details.php?id=' . $cargoId);
    }
}

if (!$canAssign && !$isDriver) { flash('error','دسترسی غیرمجاز'); redirect('/dashboard.php'); }

// تعیین وضعیت نهایی: اگر راننده تغییر کرده و بار فعال است، وضعیت باید بر اساس محدودیت‌ها تنظیم شود
if ($driverId && $status === 'Active') {
    // بررسی تعداد بارهای در حال حمل این راننده
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cargos WHERE assigned_driver_id = ? AND status = 'InTransit' AND id != ?");
    $stmt->execute(array($driverId, $cargoId));
    $inTransitCount = (int)$stmt->fetchColumn();
    
    if ($inTransitCount == 0 && $cargo['status'] === 'Active') {
        $status = 'InTransit';
    }
}

// آپدیت دیتابیس
if ($driverId && $driverId != $cargo['assigned_driver_id']) {
    $stmt = $pdo->prepare("UPDATE cargos SET 
        assigned_driver_id = ?, 
        assigned_at = NOW(),
        status = ?, 
        waybill_truck_plate = ?, 
        waybill_driver_national_id = ?, 
        waybill_smart_card = ? 
        WHERE id = ?");
    $stmt->execute(array($driverId, $status, $truck_plate, $national_id, $smart_card, $cargoId));
} else {
    $stmt = $pdo->prepare("UPDATE cargos SET 
        assigned_driver_id = ?, 
        status = ?, 
        waybill_truck_plate = ?, 
        waybill_driver_national_id = ?, 
        waybill_smart_card = ? 
        WHERE id = ?");
    $stmt->execute(array($driverId, $status, $truck_plate, $national_id, $smart_card, $cargoId));
}

flash('success', 'به‌روزرسانی شد');
redirect('./cargo-details.php?id=' . $cargoId);