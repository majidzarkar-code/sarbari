<?php
require_once __DIR__ . '/init.php';
requireRole('Admin');

if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s = $_GET['status'];
    if (in_array($s, array('new','read','fixed'))) {
        $pdo->prepare("UPDATE error_reports SET status=? WHERE id=?")->execute(array($s, $id));
        flash('success', 'وضعیت تغییر کرد');
    }
    redirect('/admin-reports.php');
}

$reports = $pdo->query("SELECT r.*, u.full_name FROM error_reports r 
    LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC")->fetchAll();

$pageTitle = 'مدیریت گزارش‌ها';
include __DIR__ . '/header.php';
?>

<h5 class="mb-3"><i class="bi bi-flag"></i> گزارش‌های کاربران</h5>

<?php if ($reports): foreach ($reports as $r): ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <strong><?= e($r['page'] ?: 'نامشخص') ?></strong>
                <small class="text-muted"><?= toJalali($r['created_at']) ?></small>
            </div>
            <p class="mb-2"><?= nl2br(e($r['error_message'])) ?></p>
            <?php if ($r['user_notes']): ?>
                <div class="alert alert-light small p-2"><?= nl2br(e($r['user_notes'])) ?></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between">
                <small><?= e($r['full_name'] ?: 'مهمان') ?></small>
                <div class="btn-group btn-group-sm">
                    <a href="?id=<?= $r['id'] ?>&status=new" class="btn btn-outline-danger <?= $r['status']==='new'?'active':'' ?>">جدید</a>
                    <a href="?id=<?= $r['id'] ?>&status=read" class="btn btn-outline-primary <?= $r['status']==='read'?'active':'' ?>">خوانده</a>
                    <a href="?id=<?= $r['id'] ?>&status=fixed" class="btn btn-outline-success <?= $r['status']==='fixed'?'active':'' ?>">رفع شد</a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-check-circle fs-1"></i><p>گزارشی نیست</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>