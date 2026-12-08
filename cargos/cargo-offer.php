<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$cargo_id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

// دریافت اطلاعات بار
$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ? AND status = 'Active' AND assigned_driver_id IS NULL");
$stmt->execute(array($cargo_id));
$cargo = $stmt->fetch();

if (!$cargo) {
    flash('error', 'بار مورد نظر یافت نشد، فعال نیست یا قبلاً راننده به آن اختصاص یافته است.');
    redirect('./dashboard.php');
}

// صاحب بار نمی‌تواند به بار خودش پیشنهاد بدهد
if ($cargo['owner_id'] == $user['id']) {
    flash('error', 'شما نمی‌توانید برای بار خودتان پیشنهاد ارسال کنید.');
    redirect('./cargo-details.php?id=' . $cargo_id);
}

// بررسی اینکه آیا این کاربر قبلاً پیشنهادی ارسال کرده است
$stmt = $pdo->prepare("SELECT id, status FROM cargo_offers WHERE cargo_id = ? AND driver_id = ?");
$stmt->execute(array($cargo_id, $user['id']));
$existing_offer = $stmt->fetch();

if ($existing_offer) {
    if ($existing_offer['status'] === 'pending') {
        flash('error', 'شما قبلاً برای این بار پیشنهاد ارسال کرده‌اید. لطفاً منتظر تایید صاحب بار باشید.');
        redirect('./cargo-details.php?id=' . $cargo_id);
    } elseif ($existing_offer['status'] === 'accepted') {
        flash('error', 'پیشنهاد شما برای این بار قبلاً پذیرفته شده است.');
        redirect('./cargo-details.php?id=' . $cargo_id);
    }
    // اگر وضعیت rejected باشد، اجازه می‌دهیم دوباره پیشنهاد بدهد (با آپدیت رکورد قبلی)
}

// بررسی تکمیل بودن پروفایل (برای اینکه مشخصات راننده در بارنامه ثبت شود)
if (!isDriverProfileComplete($pdo, $user['id'])) {
    flash('error', 'برای ارسال پیشنهاد، ابتدا باید اطلاعات پروفایل و خودروی خود را تکمیل کنید.');
    $_SESSION['redirect_after_profile'] = './cargo-offer.php?id=' . $cargo_id;
    redirect('./driver-profile.php');
}

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $price = (float)(isset($_POST['price']) ? $_POST['price'] : 0);
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');

    if ($price <= 0) $errors[] = 'قیمت پیشنهادی معتبر نیست.';

    if (empty($errors)) {
        if ($existing_offer) {
            // اگر پیشنهاد قبلی رد شده بود، همان را آپدیت می‌کنیم
            $stmt = $pdo->prepare("UPDATE cargo_offers SET price = ?, description = ?, status = 'pending', created_at = NOW() WHERE id = ?");
            $stmt->execute(array($price, $description ?: null, $existing_offer['id']));
        } else {
            // درج پیشنهاد جدید
            $stmt = $pdo->prepare("INSERT INTO cargo_offers (cargo_id, driver_id, price, description, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute(array($cargo_id, $user['id'], $price, $description ?: null));
        }
        
        flash('success', 'پیشنهاد قیمت شما با موفقیت برای صاحب بار ارسال شد.');
        redirect('./cargo-details.php?id=' . $cargo_id);
    }
}

$pageTitle = 'ارسال پیشنهاد قیمت';
include __DIR__ . '/../incloads/header.php';
?>

<div class="container py-3">
    <h5 class="mb-3"><i class="bi bi-tag text-success"></i> ارسال پیشنهاد برای بار #<?= $cargo['id'] ?></h5>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <strong><?= e($cargo['cargo_type']) ?></strong>
                <span><?= e($cargo['weight']) ?> تن</span>
            </div>
            <div class="cargo-route">
                <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($cargo['origin_city']) ?></span>
                <i class="bi bi-arrow-left"></i>
                <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($cargo['destination_city']) ?></span>
            </div>
            <div class="mt-2 text-muted small">کرایه فعلی: 
                <?= $cargo['is_negotiable'] ? 'توافقی' : numberFormat($cargo['freight_charge']) . ' تومان' ?>
            </div>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    
    <?php if ($existing_offer && $existing_offer['status'] === 'rejected'): ?>
        <div class="alert alert-warning">
            <i class="bi bi-info-circle"></i> پیشنهاد قبلی شما برای این بار رد شده بود. می‌توانید قیمت جدیدی پیشنهاد دهید.
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-cash-coin"></i> پیشنهاد شما</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">قیمت پیشنهادی (تومان) *</label>
                    <input type="number" name="price" class="form-control" min="1000" step="1000" 
                           value="<?= e(isset($_POST['price']) ? $_POST['price'] : '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">توضیحات (اختیاری)</label>
                    <textarea name="description" class="form-control" rows="2" maxlength="250"><?= e(isset($_POST['description']) ? $_POST['description'] : '') ?></textarea>
                </div>
                <div class="alert alert-info py-2 mb-0 small">
                    <i class="bi bi-info-circle"></i> با تایید پیشنهاد شما توسط صاحب بار، بار به شما اختصاص یافته و اطلاعات خودروی شما به‌طور خودکار در بارنامه ثبت می‌شود.
                </div>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-success btn-lg">ارسال پیشنهاد</button>
            <a href="./cargo-details.php?id=<?= $cargo_id ?>" class="btn btn-outline-secondary">انصراف</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../incloads/footer.php'; ?>