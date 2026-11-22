<?php
require_once __DIR__ . '/../init.php';
requireRole('Driver');

$cargoId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ? AND status = 'Active'");
$stmt->execute(array($cargoId));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد یا غیرفعال است'); redirect('./cargo-list.php'); }

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)(isset($_POST['amount']) ? $_POST['amount'] : 0);
    $desc = trim(isset($_POST['description']) ? $_POST['description'] : '');
    
    if ($amount < 100000) $errors[] = 'حداقل ۱۰۰,۰۰۰ تومان';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO cargo_offers (cargo_id, driver_id, amount, description) 
                VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE amount = VALUES(amount), 
                description = VALUES(description), status = 'pending'");
            $stmt->execute(array($cargoId, $user['id'], $amount, $desc ?: null));
            
            $pdo->prepare("INSERT INTO messages (cargo_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)")
                ->execute(array($cargoId, $user['id'], $cargo['owner_id'], 
                          'پیشنهاد جدید: ' . numberFormat($amount) . ' تومان'));
            
            flash('success', 'پیشنهاد ثبت شد');
            redirect('./cargo-details.php?id=' . $cargoId);
        } catch (PDOException $ex) {
            $errors[] = 'خطا در ثبت';
        }
    }
}

$pageTitle = 'ارسال پیشنهاد';
include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-tag"></i> ارسال پیشنهاد</h5>

<div class="card">
    <div class="card-body">
        <div class="cargo-route mb-3">
            <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($cargo['origin_city']) ?></span>
            <i class="bi bi-arrow-left"></i>
            <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($cargo['destination_city']) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <small class="text-muted">نوع بار:</small>
            <strong><?= e($cargo['cargo_type']) ?></strong>
        </div>
        <div class="d-flex justify-content-between">
            <small class="text-muted">کرایه اعلامی:</small>
            <strong>
                <?php if ($cargo['is_negotiable']): ?>
                    <span class="text-info">توافقی</span>
                <?php else: ?>
                    <?= numberFormat($cargo['freight_charge']) ?> تومان
                <?php endif; ?>
            </strong>
        </div>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post">
    <div class="card">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label">مبلغ پیشنهادی (تومان) *</label>
                <input type="number" name="amount" class="form-control form-control-lg" 
                       value="<?= $cargo['is_negotiable'] ? '' : numberFormat($cargo['freight_charge']) ?>" 
                       min="100000" step="50000" required>
            </div>
            <div class="mb-3">
                <label class="form-label">توضیحات (اختیاری)</label>
                <textarea name="description" class="form-control" rows="3" 
                          placeholder="مثلاً: با کامیون یخچال‌دار"></textarea>
            </div>
        </div>
    </div>
    
    <div class="d-grid gap-2 mb-3">
        <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-send"></i> ارسال</button>
        <a href="./cargo-details.php?id=<?= $cargoId ?>" class="btn btn-outline-secondary">انصراف</a>
    </div>
</form>

<?php include __DIR__ . '/../incloads/footer.php'; ?>