<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$cargoId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($cargoId));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$canUpload = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'] || $cargo['assigned_driver_id'] == $user['id'];
if (!$canUpload) { flash('error','دسترسی غیرمجاز'); redirect('./cargo-details.php?id=' . $cargoId); }

$errors = array();

// مسیر ذخیره‌سازی: پوشه uploads/cargo در ریشه پروژه
$uploadDir = __DIR__ . '/../uploads/cargo/' . $cargoId . '/';

// آپلود
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
    
    $files = $_FILES['photos'];
    $allowed = array('image/jpeg','image/png','image/webp','image/jpg');
    $maxSize = 5 * 1024 * 1024;
    $uploaded = 0;
    
    for ($i = 0; $i < count($files['name']) && $i < 10; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($files['size'][$i] > $maxSize) { $errors[] = "فایل {$files['name'][$i]} بزرگتر از ۵ مگابایت است."; continue; }
        if (!in_array($files['type'][$i], $allowed)) { $errors[] = "فرمت فایل {$files['name'][$i]} نامعتبر است."; continue; }
        
        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        
        if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $filename)) {
            $pdo->prepare("INSERT INTO cargo_photos (cargo_id, user_id, photo_path) VALUES (?, ?, ?)")
                ->execute(array($cargoId, $user['id'], $filename));
            $uploaded++;
        } else {
            $errors[] = "خطا در ذخیره فایل {$files['name'][$i]}.";
        }
    }
    if ($uploaded > 0) {
        flash('success', "$uploaded عکس با موفقیت آپلود شد.");
        redirect('./cargo-photos.php?id=' . $cargoId);
    }
}

// حذف
if (isset($_GET['delete'])) {
    $photoId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT * FROM cargo_photos WHERE id = ? AND cargo_id = ?");
    $stmt->execute(array($photoId, $cargoId));
    $photo = $stmt->fetch();
    if ($photo && ($user['role'] === 'Admin' || $photo['user_id'] == $user['id'])) {
        $filePath = $uploadDir . $photo['photo_path'];
        if (file_exists($filePath)) @unlink($filePath);
        $pdo->prepare("DELETE FROM cargo_photos WHERE id = ?")->execute(array($photoId));
        flash('success', 'عکس حذف شد');
    }
    redirect('./cargo-photos.php?id=' . $cargoId);
}

// دریافت لیست عکس‌ها
$stmt = $pdo->prepare("SELECT p.*, u.full_name FROM cargo_photos p 
    LEFT JOIN users u ON p.user_id = u.id WHERE p.cargo_id = ? ORDER BY p.created_at DESC");
$stmt->execute(array($cargoId));
$photos = $stmt->fetchAll();

$pageTitle = 'عکس‌های بار';
include __DIR__ . '/../incloads/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h5><i class="bi bi-images"></i> عکس‌های بار #<?= $cargoId ?></h5>
    <a href="./cargo-details.php?id=<?= $cargoId ?>" class="btn btn-sm btn-outline-secondary">بازگشت</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="mb-4">
    <label for="photoInput" class="upload-box d-block">
        <i class="bi bi-cloud-arrow-up"></i>
        <strong>برای آپلود کلیک کنید</strong>
        <div class="small text-muted">حداکثر ۱۰ عکس، هر کدام ۵ مگابایت</div>
        <input type="file" name="photos[]" id="photoInput" accept="image/*" multiple>
    </label>
    <div id="photoPreview" class="photo-grid mt-3"></div>
    <button type="submit" class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-upload"></i> آپلود</button>
</form>

<?php if ($photos): ?>
    <div class="photo-grid">
        <?php foreach ($photos as $p): ?>
            <div class="photo-item">
                <a href="<?= BASE_URL ?>/uploads/cargo/<?= $cargoId ?>/<?= e($p['photo_path']) ?>" target="_blank">
                    <img src="<?= BASE_URL ?>/uploads/cargo/<?= $cargoId ?>/<?= e($p['photo_path']) ?>" loading="lazy">
                </a>
                <?php if ($user['role'] === 'Admin' || $p['user_id'] == $user['id']): ?>
                    <a href="?id=<?= $cargoId ?>&delete=<?= $p['id'] ?>" class="delete-btn" data-confirm="حذف شود؟">
                        <i class="bi bi-trash"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-image fs-1"></i><p>هنوز عکسی نیست</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>