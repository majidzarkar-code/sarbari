<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$search = trim(isset($_GET['search']) ? $_GET['search'] : '');
$isAdmin = ($user['role'] === 'Admin');

// کوئری گرفتن لیست گفتگوهای قبلی (بدون تغییر)
$sql = "SELECT m.*, 
    CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END AS other_id,
    c.cargo_type, c.origin_city, c.destination_city,
    u.full_name AS other_name, u.role AS other_role, u.phone AS other_phone
    FROM messages m
    INNER JOIN cargos c ON m.cargo_id = c.id
    INNER JOIN users u ON u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
    WHERE (m.sender_id = ? OR m.receiver_id = ?)
    AND m.id IN (
        SELECT MAX(m2.id) FROM messages m2
        WHERE m2.cargo_id = m.cargo_id
        GROUP BY m2.cargo_id, CASE WHEN m2.sender_id = ? THEN m2.receiver_id ELSE m2.sender_id END
    )
    ORDER BY m.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(array($user['id'],$user['id'],$user['id'],$user['id'],$user['id']));
$chats = $stmt->fetchAll();

// جستجوی کاربران با توجه به سطح دسترسی
$users = array();
if ($search !== '') {
    if ($isAdmin) {
        // مدیر: جستجو بر اساس نام، شماره موبایل و شماره پلاک ماشین
        $stmt = $pdo->prepare("SELECT id, full_name, phone, role, license_plate FROM users 
            WHERE id != ? AND (phone LIKE ? OR full_name LIKE ? OR license_plate LIKE ?) 
            ORDER BY full_name LIMIT 20");
        $stmt->execute(array($user['id'], "%$search%", "%$search%", "%$search%"));
    } else {
        // سایر کاربران: جستجو فقط بر اساس نام
        $stmt = $pdo->prepare("SELECT id, full_name, phone, role, license_plate FROM users 
            WHERE id != ? AND (full_name LIKE ?) 
            ORDER BY full_name LIMIT 20");
        $stmt->execute(array($user['id'], "%$search%"));
    }
    $users = $stmt->fetchAll();
}

$pageTitle = 'پیام‌ها';
include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-chat-dots"></i> پیام‌ها</h5>

<!-- جستجوی کاربر -->
<div class="card">
    <div class="card-header"><i class="bi bi-search"></i> جستجوی کاربر</div>
    <div class="card-body">
        <form method="get" class="input-group">
            <input type="text" name="search" class="form-control" 
                   placeholder="<?= $isAdmin ? 'نام، شماره موبایل یا پلاک ماشین...' : 'جستجو بر اساس نام...' ?>" 
                   value="<?= e($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<?php if ($search !== ''): ?>
    <?php if ($users): ?>
        <?php foreach ($users as $u): ?>
            <a href="direct-chat.php?user=<?= $u['id'] ?>" class="text-decoration-none text-dark">
                <div class="card mb-2">
                    <div class="card-body py-2">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width:48px;height:48px;background:#0d6efd;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <div class="flex-grow-1">
                                <strong><?= e($u['full_name']) ?></strong>
                                <div class="small text-muted" dir="ltr"><?= e($u['phone']) ?></div>
                                <div class="small"><?= roleLabel($u['role']) ?></div>
                                
                                <?php if ($isAdmin && !empty($u['license_plate'])): ?>
                                    <div class="small text-primary">پلاک: <?= e($u['license_plate']) ?></div>
                                <?php endif; ?>
                            </div>
                            <i class="bi bi-chevron-left text-muted"></i>
                        </div>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">کاربری با این مشخصات پیدا نشد</div>
    <?php endif; ?>
<?php endif; ?>

<!-- گفتگوهای قبلی -->
<h6 class="mt-4 mb-2"><i class="bi bi-clock-history"></i> گفتگوهای قبلی</h6>

<?php if ($chats): foreach ($chats as $c): ?>
    <a href="./direct-chat.php?cargo=<?= $c['cargo_id'] ?>&user=<?= $c['other_id'] ?>" class="text-decoration-none text-dark">
        <div class="card mb-2">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:48px;height:48px;background:#0d6efd;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($c['other_name']) ?></strong>
                            <small class="text-muted"><?= toJalali($c['created_at']) ?></small>
                        </div>
                        <small class="text-muted d-block"><?= e($c['cargo_type']) ?></small>
                        <small class="text-truncate d-block"><?= e(mb_substr($c['message'], 0, 50)) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </a>
<?php endforeach; else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-chat-square-text fs-1"></i>
        <p>گفتگویی ندارید</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>