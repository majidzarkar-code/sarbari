<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$where = array();
$params = array();

if ($user['role'] === 'Admin') {
    $where[] = "1=1";
} elseif ($user['role'] === 'Driver') {
    $where[] = "c.assigned_driver_id = ?";
    $params[] = $user['id'];
} else {
    $where[] = "c.owner_id = ?";
    $params[] = $user['id'];
}

switch ($filter) {
    case 'active': $where[] = "c.status='Active'"; break;
    case 'in_transit': $where[] = "c.status='InTransit'"; break;
    case 'delivered': $where[] = "c.status='Delivered'"; break;
    case 'cancelled': $where[] = "c.status='Cancelled'"; break;
    case 'negotiable': $where[] = "c.is_negotiable=1"; break;
}

$whereSql = implode(' AND ', $where);
$stmt = $pdo->prepare("SELECT c.* FROM cargos c WHERE $whereSql ORDER BY c.created_at DESC LIMIT 100");
$stmt->execute($params);
$cargos = $stmt->fetchAll();

$titles = array('all'=>'همه بارها','active'=>'بارهای فعال','in_transit'=>'در حال حمل',
                'delivered'=>'تحویل شده','cancelled'=>'لغو شده','negotiable'=>'توافقی');
$pageTitle = isset($titles[$filter]) ? $titles[$filter] : 'بارهای من';

include __DIR__ . '/../incloads/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-box-seam"></i> <?= e($pageTitle) ?></h5>
    <a href="/../dashboard.php" class="btn btn-sm btn-outline-secondary">داشبورد</a>
</div>

<?php if ($cargos): foreach ($cargos as $c):
    $vi = getVehicleInfo($c['vehicle_categories'], $c['vehicle_preferences']); ?>
    <div class="cargo-card status-<?= $c['status'] ?>">
        <div class="d-flex justify-content-between mb-2">
            <strong><?= e($c['cargo_type']) ?></strong>
            <span class="badge-soft badge-soft-<?= statusColor($c['status']) ?>"><?= statusLabel($c['status']) ?></span>
        </div>
        <div class="cargo-route">
            <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($c['origin_city']) ?></span>
            <i class="bi bi-arrow-left"></i>
            <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($c['destination_city']) ?></span>
        </div>
        <div class="cargo-meta">
            <span><i class="bi bi-calendar"></i> <?= toJalali($c['created_at']) ?></span>
            <span><i class="bi bi-box"></i> <?= e($c['weight']) ?> تن</span>
            <?php if ($vi['category_label']): ?>
                <span><i class="bi <?= $vi['icon'] ?>"></i> <?= e($vi['subtype_label']) ?></span>
            <?php endif; ?>
            <?php if ($c['is_negotiable']): ?><span class="badge bg-info">توافقی</span><?php endif; ?>
        </div>
        <div class="cargo-price">
            <?php if ($c['is_negotiable']): ?><span class="text-info">💰 کرایه توافقی</span>
            <?php else: ?><?= numberFormat($c['freight_charge']) ?> تومان<?php endif; ?>
        </div>
        
        <div class="d-flex gap-2 mt-2 flex-wrap">
            <a href="./cargo-details.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-eye"></i> مشاهده</a>
            <?php if ($user['role'] === 'Admin' || $c['owner_id'] == $user['id']): ?>
                <a href="./cargo-edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> ویرایش</a>
                <?php if ($c['status'] !== 'Delivered'): ?>
                    <a href="./cargo-deliver.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-success" data-confirm="مطمئنید؟">
                        <i class="bi bi-check-circle"></i> تحویل شد
                    </a>
                <?php endif; ?>
                <a href="./cargo-delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" data-confirm="از حذف مطمئنید؟">
                    <i class="bi bi-trash"></i> حذف
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox fs-1"></i><p>هیچ باری در این دسته نیست</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>