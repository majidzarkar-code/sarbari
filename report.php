<?php
require_once __DIR__ . '/../init.php';

$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page = trim(isset($_POST['page']) ? $_POST['page'] : '');
    $msg = trim(isset($_POST['error_message']) ? $_POST['error_message'] : '');
    $notes = trim(isset($_POST['user_notes']) ? $_POST['user_notes'] : '');
    
    if (empty($msg)) $errors[] = 'توضیح خطا الزامی';
    
    if (empty($errors)) {
        $userId = isLoggedIn() ? currentUser()['id'] : null;
        $pdo->prepare("INSERT INTO error_reports (user_id, page, error_message, user_notes) VALUES (?,?,?,?)")
            ->execute(array($userId, $page ?: null, $msg, $notes ?: null));
        flash('success', 'گزارش ثبت شد. متشکریم.');
        redirect('/incloads/report.php');
    }
}

$pageTitle = 'گزارش مشکل';
include __DIR__ . '/header.php';
?>

<h5 class="mb-3"><i class="bi bi-bug"></i> گزارش مشکل</h5>

<div class="alert alert-info small">
    <i class="bi bi-info-circle"></i> اگر با خطا مواجه شدید، برای ما بفرستید تا سریع رفع شود.
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post">
    <div class="card">
        <div class="card-body">
            <div class="mb-3"><label class="form-label">صفحه مشکل‌دار</label>
                <input type="text" name="page" class="form-control" value="<?= e(isset($_SERVER['HTTP_REFERER'])?$_SERVER['HTTP_REFERER']:'') ?>"></div>
            <div class="mb-3"><label class="form-label">توضیح مشکل *</label>
                <textarea name="error_message" class="form-control" rows="4" required></textarea></div>
            <div class="mb-3"><label class="form-label">اطلاعات بیشتر</label>
                <textarea name="user_notes" class="form-control" rows="2"></textarea></div>
        </div>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> ارسال</button>
</form>

<?php include __DIR__ . '/footer.php'; ?>