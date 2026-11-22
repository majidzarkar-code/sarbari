<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$canDelete = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'];
if (!$canDelete) { flash('error','دسترسی غیرمجاز'); redirect('./cargo-details.php?id=' . $id); }

$pdo->prepare("DELETE FROM cargos WHERE id = ?")->execute(array($id));
flash('success', 'بار حذف شد');
redirect('./cargo-my.php?filter=all');