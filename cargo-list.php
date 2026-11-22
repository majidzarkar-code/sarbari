<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$origin = trim(isset($_GET['origin']) ? $_GET['origin'] : '');
$dest = trim(isset($_GET['destination']) ? $_GET['destination'] : '');
$vehicleFilter = isset($_GET['vehicle_filter']) ? $_GET['vehicle_filter'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'Active';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = array("1=1");
$params = array();

if ($origin !== '') { $where[] = "c.origin_city LIKE ?"; $params[] = "%$origin%"; }
if ($dest !== '') { $where[] = "c.destination_city LIKE ?"; $params[] = "%$dest%"; }
if ($vehicleFilter !== '') { $where[] = "c.vehicle_preferences = ?"; $params[] = $vehicleFilter; }
if ($status !== 'all') { $where[] = "c.status = ?"; $params[] = $status; }

$whereSql = implode(' AND ', $where);

$count = $pdo->prepare("SELECT COUNT(*) FROM cargos c WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "SELECT c.*, o.full_name AS owner_name FROM cargos c 
        LEFT JOIN users o ON c.owner_id = o.id 
        WHERE $whereSql ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cargos = $stmt->fetchAll();

$structure = getVehicleStructure();
$pageTitle = 'لیست بارها';
include __DIR__ . '/../incloads/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-list-ul"></i> لیست بارها</h5>
    <?php if ($user['role'] !== 'Driver'): ?>
        <a href="cargo-create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus"></i> ثبت</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-6 col-md-3">
                <input type="text" name="origin" class="form-control form-control-sm" placeholder="مبدا" value="<?= e($origin) ?>">
            </div>
            <div class="col-6 col-md-3">
                <input type="text" name="destination" class="form-control form-control-sm" placeholder="مقصد" value="<?= e($dest) ?>">
            </div>
            <div class="col-6 col-md-3">
                <select name="vehicle_filter" class="form-select form-select-sm">
                    <option value="">همه خودروها</option>
                    <?php foreach ($structure as $cat): ?>
                        <optgroup label="<?= e($cat['label']) ?>">
                            <?php foreach ($cat['subtypes'] as $sk => $sv): ?>
                                <option value="<?= $sk ?>" <?= $vehicleFilter === $sk ? 'selected' : '' ?>><?= e($sv) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>فعال</option>
                    <option value="InTransit" <?= $status === 'InTransit' ? 'selected' : '' ?>>در حال حمل</option>
                    <option value="Delivered" <?= $status === 'Delivered' ? 'selected' : '' ?>>تحویل شده</option>
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>همه</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> جستجو</button>
                <a href="cargo-list.php" class="btn btn-outline-secondary btn-sm">پاک کردن</a>
                <span class="text-muted small ms-2"><?= numberFormat($total) ?> بار</span>
            </div>
        </form>
    </div>
</div>

<?php if ($cargos): foreach ($cargos as $c): 
    $vi = getVehicleInfo($c['vehicle_categories'], $c['vehicle_preferences']); ?>
    <a href="cargo-details.php?id=<?= $c['id'] ?>" class="text-decoration-none text-dark">
        <div class="cargo-card status-<?= $c['status'] ?>">
            <div class="d-flex justify-content-between mb-1">
                <strong><?= e($c['cargo_type']) ?></strong>
                <span class="badge-soft badge-soft-<?= statusColor($c['status']) ?>"><?= statusLabel($c['status']) ?></span>
            </div>
            <div class="cargo-route">
                <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($c['origin_city']) ?></span>
                <i class="bi bi-arrow-left"></i>
                <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($c['destination_city']) ?></span>
            </div>
            <div class="cargo-meta">
                <span><i class="bi bi-box"></i> <?= e($c['weight']) ?> تن</span>
                <?php if ($vi['category_label']): ?>
                    <span><i class="bi <?= $vi['icon'] ?>"></i> <?= e($vi['subtype_label']) ?></span>
                <?php endif; ?>
                <span><i class="bi bi-person"></i> <?= e($c['owner_name']) ?></span>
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
<?php endforeach; ?>

<?php if ($totalPages > 1): ?>
    <nav><ul class="pagination justify-content-center">
        <?php $qp = $_GET; for ($i = 1; $i <= $totalPages; $i++): $qp['page'] = $i; ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= e(http_build_query($qp)) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
    </ul></nav>
<?php endif; ?>

<?php else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox fs-1"></i>
        <p>هیچ باری یافت نشد</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>