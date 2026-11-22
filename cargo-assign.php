<?php
require_once __DIR__ . '/../init.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/dashboard.php');

$cargoId = (int)(isset($_POST['cargo_id']) ? $_POST['cargo_id'] : 0);
$driverId = (int)(isset($_POST['driver_id']) ? $_POST['driver_id'] : 0);
$status = isset($_POST['status']) ? $_POST['status'] : 'Active';
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($cargoId));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$canAssign = in_array($user['role'], array('Admin','FreightCompany'));
$isDriver = $user['role'] === 'Driver' && $cargo['assigned_driver_id'] == $user['id'];

if (!$canAssign && !$isDriver) { flash('error','دسترسی غیرمجاز'); redirect('/dashboard.php'); }

if ($canAssign) {
    $pdo->prepare("UPDATE cargos SET assigned_driver_id=?, status=? WHERE id=?")
        ->execute(array($driverId ?: null, $status, $cargoId));
} else {
    $pdo->prepare("UPDATE cargos SET status=? WHERE id=?")->execute(array($status, $cargoId));
}

flash('success', 'به‌روزرسانی شد');
redirect('./cargo-details.php?id=' . $cargoId);