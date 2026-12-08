<?php
require_once __DIR__ . '/init.php';
requireLogin();

$user = currentUser();
$stats = getUserStats($pdo, $user['id'], $user['role']);

// آخرین بارها
if ($user['role'] === 'Admin') {
    $cargos = $pdo->query("SELECT c.*, o.full_name AS owner_name 
        FROM cargos c LEFT JOIN users o ON c.owner_id = o.id 
        ORDER BY c.created_at DESC LIMIT 5")->fetchAll();
} elseif ($user['role'] === 'Driver') {
    $stmt = $pdo->prepare("SELECT c.*, o.full_name AS owner_name 
        FROM cargos c LEFT JOIN users o ON c.owner_id = o.id 
        WHERE c.assigned_driver_id = ? ORDER BY c.created_at DESC LIMIT 5");
    $stmt->execute(array($user['id']));
    $cargos = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.* FROM cargos c 
        WHERE c.owner_id = ? ORDER BY c.created_at DESC LIMIT 5");
    $stmt->execute(array($user['id']));
    $cargos = $stmt->fetchAll();
}

$pageTitle = 'داشبورد';
include __DIR__ . '/incloads/header.php';
?>

<h5 class="mb-3">👋 سلام <?= e(explode(' ', $user['full_name'])[0]) ?></h5>

<!-- آمار کلیک‌پذیر -->
<div class="row g-2 mb-4">
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-my.php?filter=all" class="stat-link">
            <div class="stat-card">
                <i class="bi bi-box-seam icon text-primary"></i>
                <div class="value"><?= numberFormat($stats['total']) ?></div>
                <div class="label"><?= $user['role'] === 'Driver' ? 'کل حمل‌ها' : 'کل بارها' ?></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-my.php?filter=active" class="stat-link">
            <div class="stat-card">
                <i class="bi bi-hourglass-split icon text-success"></i>
                <div class="value"><?= numberFormat($stats['active']) ?></div>
                <div class="label">فعال</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-my.php?filter=in_transit" class="stat-link">
            <div class="stat-card">
                <i class="bi bi-truck icon text-warning"></i>
                <div class="value"><?= numberFormat($stats['in_transit']) ?></div>
                <div class="label">در حال حمل</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-my.php?filter=delivered" class="stat-link">
            <div class="stat-card">
                <i class="bi bi-check2-circle icon text-info"></i>
                <div class="value"><?= numberFormat($stats['delivered']) ?></div>
                <div class="label">تحویل شده</div>
            </div>
        </a>
    </div>
</div>

<!-- دسترسی سریع -->
<!-- دسترسی سریع -->
<div class="row g-2 mb-4 d-none d-md-flex">
    <?php if ($user['role'] === 'Admin' || $user['role'] === 'CargoOwner' || $user['role'] === 'FreightCompany'): ?>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-create.php" class="btn btn-primary w-100 py-3">
            <i class="bi bi-plus-circle d-block fs-4 mb-1"></i> ثبت بار
        </a>
    </div>
    <?php endif; ?>
    <?php if ($user['role'] === 'Driver'): ?>
<div class="col-6 col-md-3">
    <a href="./cargos/cargo-offers.php?mine=1" class="btn btn-outline-primary w-100 py-3">
        <i class="bi bi-tags d-block fs-4 mb-1"></i> پیشنهادهای من
    </a>
</div>
<?php endif; ?>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-list.php" class="btn btn-outline-primary w-100 py-3">
            <i class="bi bi-search d-block fs-4 mb-1"></i> جستجو
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="./cargos/cargo-chats.php" class="btn btn-outline-primary w-100 py-3">
            <i class="bi bi-chat-dots d-block fs-4 mb-1"></i> پیام‌ها
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="./incloads/profile.php" class="btn btn-outline-primary w-100 py-3">
            <i class="bi bi-person d-block fs-4 mb-1"></i> پروفایل
        </a>
    </div>
</div>

<!-- آخرین بارها -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history"></i> آخرین بارها</span>
        <a href="./cargos/cargo-my.php?filter=all" class="btn btn-sm btn-outline-primary">همه</a>
    </div>
    <div class="card-body p-2">
        <?php if ($cargos): foreach ($cargos as $c): 
            $vi = getVehicleInfo($c['vehicle_categories'], $c['vehicle_preferences']); ?>
            <a href="./cargos/cargo-details.php?id=<?= $c['id'] ?>" class="text-decoration-none text-dark">
                <div class="cargo-card status-<?= $c['status'] ?>">
                    <div class="d-flex justify-content-between mb-1">
                        <strong><?= e($c['cargo_type']) ?></strong>
                        <span class="badge-soft badge-soft-<?= statusColor($c['status']) ?>">
                            <?= statusLabel($c['status']) ?>
                        </span>
                    </div>
                    <div class="cargo-route">
                        <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($c['origin_city']) ?></span>
                        <i class="bi bi-arrow-left"></i>
                        <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($c['destination_city']) ?></span>
                    </div>
                    <div class="cargo-meta">
                        <span><i class="bi bi-calendar"></i> <?= toJalali($c['created_at']) ?></span>
                        <?php if ($vi['category_label']): ?>
                            <span><i class="bi <?= $vi['icon'] ?>"></i> <?= e($vi['category_label']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="cargo-price">
                        <?php if ($c['is_negotiable']): ?>
                            <span class="text-info">💰 کرایه توافقی</span>
                        <?php else: ?>
                            <?= numberFormat($c['freight_charge']) ?> تومان
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        <?php endforeach; else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1"></i>
                <p>هنوز باری ثبت نشده</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/incloads/footer.php'; ?>