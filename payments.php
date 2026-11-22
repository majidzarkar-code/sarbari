<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$where = $user['role'] === 'Admin' ? '1=1' : 'p.user_id = ?';
$params = $user['role'] === 'Admin' ? array() : array($user['id']);

$stmt = $pdo->prepare("SELECT p.*, c.cargo_type, c.origin_city, c.destination_city 
    FROM payments p INNER JOIN cargos c ON p.cargo_id = c.id 
    WHERE $where ORDER BY p.created_at DESC");
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle = 'پرداخت‌ها';
include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-credit-card"></i> پرداخت‌ها</h5>

<?php if ($payments): foreach ($payments as $p): ?>
    <div class="card mb-2">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between mb-2">
                <strong><?= e($p['cargo_type']) ?></strong>
                <span class="badge bg-<?= $p['status']==='paid'?'success':($p['status']==='failed'?'danger':'warning') ?>">
                    <?= $p['status']==='paid'?'پرداخت شده':($p['status']==='failed'?'ناموفق':'در انتظار') ?>
                </span>
            </div>
            <div class="small text-muted mb-2"><?= e($p['origin_city']) ?> → <?= e($p['destination_city']) ?></div>
            <div class="d-flex justify-content-between">
                <span class="fw-bold text-success"><?= numberFormat($p['amount']) ?> تومان</span>
                <small><?= toJalali($p['created_at']) ?></small>
            </div>
            <?php if ($p['ref_id']): ?>
                <div class="small text-muted mt-2">شماره پیگیری: <span dir="ltr"><?= e($p['ref_id']) ?></span></div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-receipt fs-1"></i><p>پرداختی ثبت نشده</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>