<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $fullName = trim(isset($_POST['full_name']) ? $_POST['full_name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $company = trim(isset($_POST['company_name']) ? $_POST['company_name'] : '');
    $plate = trim(isset($_POST['license_plate']) ? $_POST['license_plate'] : '');
    $bio = trim(isset($_POST['bio']) ? $_POST['bio'] : '');
    
    if (empty($fullName)) $errors[] = 'نام کامل الزامی';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل نامعتبر';
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, company_name=?, license_plate=?, bio=? WHERE id=?");
        $stmt->execute(array($fullName, $email ?: null, $company ?: null, $plate ?: null, $bio ?: null, $user['id']));
        $_SESSION['full_name'] = $fullName;
        flash('success', 'ذخیره شد');
        redirect('profile.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $f = $_FILES['avatar'];
    $allowed = array('image/jpeg','image/png','image/webp','image/jpg');
    if ($f['size'] > 2*1024*1024) $errors[] = 'حجم زیاد';
    elseif (!in_array($f['type'], $allowed)) $errors[] = 'فرمت نامعتبر';
    else {
        $dir = __DIR__ . '/../uploads/avatars/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], $dir . $filename)) {
            $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id=?");
            $stmt->execute(array($user['id']));
            $old = $stmt->fetchColumn();
            if ($old && file_exists($dir . $old)) @unlink($dir . $old);
            $pdo->prepare("UPDATE users SET avatar=? WHERE id=?")->execute(array($filename, $user['id']));
            $_SESSION['avatar'] = $filename;
            flash('success', 'عکس تغییر کرد');
            redirect('profile.php');
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute(array($user['id']));
$userData = $stmt->fetch();

$stats = getUserStats($pdo, $user['id'], $user['role']);
$avatarPath = avatarUrl($userData['avatar']);

$pageTitle = 'پروفایل';
include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-person-circle"></i> پروفایل</h5>

<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body text-center py-4">
        <form method="post" enctype="multipart/form-data" class="mb-3">
            <label for="avatarInput" style="cursor:pointer;display:inline-block;position:relative;">
                <img src="<?= $avatarPath ?>" style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid #0d6efd;">
                <div style="position:absolute;bottom:0;right:0;background:#0d6efd;color:#fff;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid #fff;">
                    <i class="bi bi-camera-fill"></i>
                </div>
            </label>
            <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display:none;" onchange="this.form.submit()">
            <small class="d-block text-muted mt-2">برای تغییر عکس کلیک کنید</small>
        </form>
        <h5><?= e($userData['full_name']) ?></h5>
        <p class="text-muted" dir="ltr"><?= e($userData['phone']) ?></p>
        <span class="badge bg-primary"><?= roleLabel($userData['role']) ?></span>
        <?php if ($userData['company_name']): ?>
            <div class="mt-2 small text-muted"><i class="bi bi-building"></i> <?= e($userData['company_name']) ?></div>
        <?php endif; ?>
        <?php if ($userData['license_plate']): ?>
            <div class="mt-2 small text-muted"><i class="bi bi-truck"></i> پلاک: <?= e($userData['license_plate']) ?></div>
        <?php endif; ?>
        <div class="mt-3 small text-muted"><i class="bi bi-calendar"></i> عضویت از <?= toJalali($userData['created_at']) ?></div>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="stat-card"><i class="bi bi-box-seam icon text-primary"></i>
        <div class="value"><?= numberFormat($stats['total']) ?></div>
        <div class="label"><?= $userData['role']==='Driver'?'کل حمل‌ها':'کل بارها' ?></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><i class="bi bi-truck icon text-warning"></i>
        <div class="value"><?= numberFormat($stats['in_transit']) ?></div><div class="label">در حال حمل</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><i class="bi bi-check-circle icon text-info"></i>
        <div class="value"><?= numberFormat($stats['delivered']) ?></div><div class="label">تحویل شده</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><i class="bi bi-person icon text-success"></i>
        <div class="value"><?= numberFormat($stats['active']) ?></div><div class="label">فعال</div></div></div>
</div>

<form method="post">
    <input type="hidden" name="action" value="update">
    <div class="card">
        <div class="card-header"><i class="bi bi-pencil"></i> ویرایش</div>
        <div class="card-body">
            <div class="mb-3"><label class="form-label">نام کامل</label>
                <input type="text" name="full_name" class="form-control" value="<?= e($userData['full_name']) ?>" required></div>
            <div class="mb-3"><label class="form-label">ایمیل</label>
                <input type="email" name="email" class="form-control" value="<?= e($userData['email']) ?>"></div>
            <div class="mb-3"><label class="form-label">موبایل</label>
                <input type="tel" class="form-control" value="<?= e($userData['phone']) ?>" disabled></div>
            <?php if ($userData['role'] === 'FreightCompany'): ?>
                <div class="mb-3"><label class="form-label">نام شرکت</label>
                    <input type="text" name="company_name" class="form-control" value="<?= e($userData['company_name']) ?>"></div>
            <?php endif; ?>
            <?php if ($userData['role'] === 'Driver'): ?>
                <div class="mb-3"><label class="form-label">پلاک</label>
                    <input type="text" name="license_plate" class="form-control" value="<?= e($userData['license_plate']) ?>"></div>
            <?php endif; ?>
            <div class="mb-3"><label class="form-label">درباره من</label>
                <textarea name="bio" class="form-control" rows="3"><?= e($userData['bio']) ?></textarea></div>
        </div>
    </div>
    <div class="d-grid gap-2 mb-3">
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-circle"></i> ذخیره</button>
        <a href="logout.php" class="btn btn-outline-danger"><i class="bi bi-box-arrow-left"></i> خروج</a>
    </div>
</form>

<?php include __DIR__ . '/../incloads/footer.php'; ?>