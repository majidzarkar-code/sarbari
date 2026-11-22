<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$mine = isset($_GET['mine']);

// راننده پیشنهادهای خودش را می‌بیند
if ($user['role'] === 'Driver' || $mine) {
    $stmt = $pdo->prepare("SELECT o.*, c.cargo_type, c.origin_city, c.destination_city, 
        c.freight_charge AS base_price, c.status AS cargo_status
        FROM cargo_offers o INNER JOIN cargos c ON o.cargo_id = c.id
        WHERE o.driver_id = ? ORDER BY o.created_at DESC");
    $stmt->execute(array($user['id']));
    $offers = $stmt->fetchAll();
    $pageTitle = 'پیشنهادهای من';
} else {
    // صاحب بار پیشنهادهای دریافتی
    // قبول پیشنهاد
    if (isset($_GET['accept'])) {
        $offerId = (int)$_GET['accept'];
        $stmt = $pdo->prepare("SELECT o.*, c.owner_id FROM cargo_offers o 
            INNER JOIN cargos c ON o.cargo_id = c.id WHERE o.id = ?");
        $stmt->execute(array($offerId));
        $offer = $stmt->fetch();
        
        if ($offer && ($user['role'] === 'Admin' || $offer['owner_id'] == $user['id'])) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE cargo_offers SET status='accepted' WHERE id=?")->execute(array($offerId));
                $pdo->prepare("UPDATE cargo_offers SET status='rejected' WHERE cargo_id=? AND id!=?")
                    ->execute(array($offer['cargo_id'], $offerId));
                $pdo->prepare("UPDATE cargos SET assigned_driver_id=?, freight_charge=?, status='InTransit' WHERE id=?")
                    ->execute(array($offer['driver_id'], $offer['amount'], $offer['cargo_id']));
                $pdo->prepare("INSERT INTO messages (cargo_id, sender_id, receiver_id, message) VALUES (?,?,?,?)")
                    ->execute(array($offer['cargo_id'], $user['id'], $offer['driver_id'],
                              'پیشنهاد شما پذیرفته شد. کرایه: ' . numberFormat($offer['amount'])));
                $pdo->commit();
                flash('success', 'پیشنهاد پذیرفته شد');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'خطا');
            }
        }
        redirect('/cargos/cargo-offers.php');
    }
    
    $stmt = $pdo->prepare("SELECT o.*, c.cargo_type, c.origin_city, c.destination_city,
        c.freight_charge AS base_price, u.full_name AS driver_name, u.license_plate, u.phone AS driver_phone
        FROM cargo_offers o 
        INNER JOIN cargos c ON o.cargo_id = c.id
        INNER JOIN users u ON o.driver_id = u.id
        WHERE " . ($user['role'] === 'Admin' ? '1=1' : 'c.owner_id = ?') . "
        ORDER BY o.created_at DESC");
    $stmt->execute($user['role'] === 'Admin' ? array() : array($user['id']));
    $offers = $stmt->fetchAll();
    $pageTitle = 'پیشنهادات';
}

include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-tags"></i> <?= e($pageTitle) ?></h5>

<?php if ($offers): foreach ($offers as $o): ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <strong><?= e($o['cargo_type']) ?></strong>
                <span class="badge bg-<?= $o['status']==='accepted'?'success':($o['status']==='rejected'?'danger':'warning') ?>">
                    <?= $o['status']==='pending'?'در انتظار':($o['status']==='accepted'?'پذیرفته':'رد شده') ?>
                </span>
            </div>
            <div class="cargo-route mb-2">
                <span><?= e($o['origin_city']) ?></span>
                <i class="bi bi-arrow-left"></i>
                <span><?= e($o['destination_city']) ?></span>
            </div>
            <?php if (isset($o['driver_name'])): ?>
                <div class="small mb-1">راننده: <strong><?= e($o['driver_name']) ?></strong></div>
                <div class="small mb-1">پلاک: <?= e($o['license_plate'] ?: '-') ?></div>
                <div class="small mb-1">تلفن: <span dir="ltr"><?= e($o['driver_phone']) ?></span></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small text-muted">کرایه اعلامی: <?= numberFormat($o['base_price']) ?></span>
                <strong class="text-success">پیشنهاد: <?= numberFormat($o['amount']) ?> تومان</strong>
            </div>
            <div class="d-flex gap-2">
                <a href="./cargo-details.php?id=<?= $o['cargo_id'] ?>" class="btn btn-sm btn-outline-primary">مشاهده بار</a>
                <?php if (isset($o['driver_name']) && $o['status'] === 'pending'): ?>
                    <a href="?accept=<?= $o['id'] ?>" class="btn btn-sm btn-success" data-confirm="پذیرش؟">قبول</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; else: ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox fs-1"></i><p>هیچ پیشنهادی نیست</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>