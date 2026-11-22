<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$canDeliver = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'] || $cargo['assigned_driver_id'] == $user['id'];
if (!$canDeliver) { flash('error','دسترسی غیرمجاز'); redirect('./cargo-details.php?id=' . $id); }

$pdo->prepare("UPDATE cargos SET status='Delivered' WHERE id = ?")->execute(array($id));
flash('success', 'بار به عنوان تحویل شده ثبت شد');
redirect('./cargo-details.php?id=' . $id);