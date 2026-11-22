<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$authority = isset($_GET['Authority']) ? $_GET['Authority'] : '';
$status = isset($_GET['Status']) ? $_GET['Status'] : '';

if (!$authority) { flash('error','اطلاعات نامعتبر'); redirect('/dashboard.php'); }

$stmt = $pdo->prepare("SELECT * FROM payments WHERE authority = ? AND user_id = ?");
$stmt->execute(array($authority, $user['id']));
$payment = $stmt->fetch();

if (!$payment) { flash('error','پرداخت یافت نشد'); redirect('/dashboard.php'); }

if ($status !== 'OK') {
    $pdo->prepare("UPDATE payments SET status='cancelled' WHERE id=?")->execute(array($payment['id']));
    flash('error', 'پرداخت لغو شد');
    redirect('/cargos/cargo-details.php?id=' . $payment['cargo_id']);
}

$result = zarinpalVerify($payment['amount'], $authority);

if (isset($result['data']['code']) && $result['data']['code'] == 100) {
    $refId = $result['data']['ref_id'];
    $pdo->prepare("UPDATE payments SET status='paid', ref_id=?, paid_at=NOW() WHERE id=?")
        ->execute(array($refId, $payment['id']));
    flash('success', 'پرداخت موفق. پیگیری: ' . $refId);
} else {
    $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute(array($payment['id']));
    flash('error', 'پرداخت ناموفق');
}

redirect('/cargos/cargo-details.php?id=' . $payment['cargo_id']);