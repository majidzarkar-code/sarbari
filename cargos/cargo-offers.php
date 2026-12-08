<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$isDriver = ($user['role'] === 'Driver');
$mine = isset($_GET['mine']) || $isDriver; // راننده همیشه پیشنهادهای خودش را می‌بیند

// ==========================================
// پردازش تایید پیشنهاد (فقط برای باربری/ادمین)
// ==========================================
if (!$isDriver && isset($_GET['accept'])) {
    $offerId = (int)$_GET['accept'];
    $stmt = $pdo->prepare("SELECT o.*, c.owner_id, u.license_plate, u.national_id, u.smart_card 
        FROM cargo_offers o 
        INNER JOIN cargos c ON o.cargo_id = c.id 
        INNER JOIN users u ON o.driver_id = u.id
        WHERE o.id = ?");
    $stmt->execute(array($offerId));
    $offer = $stmt->fetch();
    
    if ($offer && ($user['role'] === 'Admin' || $offer['owner_id'] == $user['id'])) {
        // بررسی تعداد بارهای در حال حمل و فعال راننده
        $stmt = $pdo->prepare("SELECT 
            SUM(status='InTransit') AS in_transit_count,
            SUM(status='Active') AS active_count
            FROM cargos WHERE assigned_driver_id = ?");
        $stmt->execute(array($offer['driver_id']));
        $counts = $stmt->fetch();
        $inTransitCount = (int)$counts['in_transit_count'];
        $activeCount = (int)$counts['active_count'];
        
        if ($activeCount >= 2) {
            flash('error', 'این راننده در حال حاضر ۲ بار «فعال» دارد. امکان تایید وجود ندارد.');
        } else {
            // تعیین وضعیت جدید بار
            $newStatus = ($inTransitCount == 0) ? 'InTransit' : 'Active';
            
            $pdo->beginTransaction();
            try {
                // تایید این پیشنهاد
                $pdo->prepare("UPDATE cargo_offers SET status='accepted' WHERE id=?")->execute(array($offerId));
                // رد کردن بقیه پیشنهادها
                $pdo->prepare("UPDATE cargo_offers SET status='rejected' WHERE cargo_id=? AND id!=?")
                    ->execute(array($offer['cargo_id'], $offerId));
                
                // اختصاص راننده به بار، ثبت زمان اختصاص، اطلاعات بارنامه و تغییر وضعیت
                $pdo->prepare("UPDATE cargos SET 
                    assigned_driver_id=?, 
                    assigned_at=NOW(), 
                    freight_charge=?, 
                    is_negotiable=0,
                    waybill_truck_plate=?, 
                    waybill_driver_national_id=?, 
                    waybill_smart_card=?,
                    status=? 
                    WHERE id=?")
                    ->execute(array(
                        $offer['driver_id'], 
                        $offer['price'], 
                        $offer['license_plate'], 
                        $offer['national_id'], 
                        $offer['smart_card'], 
                        $newStatus,
                        $offer['cargo_id']
                    ));
                
                // ارسال پیام به راننده
                $msg = 'پیشنهاد شما پذیرفته شد. کرایه: ' . numberFormat($offer['price']) . 
                       ' - وضعیت بار: ' . statusLabel($newStatus);
                $pdo->prepare("INSERT INTO messages (cargo_id, sender_id, receiver_id, message) VALUES (?,?,?,?)")
                    ->execute(array($offer['cargo_id'], $user['id'], $offer['driver_id'], $msg));
                
                $pdo->commit();
                flash('success', 'پیشنهاد پذیرفته شد و راننده به بار اختصاص یافت. وضعیت جدید بار: ' . statusLabel($newStatus));
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'خطا در ثبت اطلاعات');
            }
        }
    }
   redirect('./cargo-details.php?id=' . $offer['cargo_id']);
}

// ==========================================
// پردازش رد پیشنهاد (فقط برای باربری/ادمین)
// ==========================================
if (!$isDriver && isset($_GET['reject'])) {
    $offerId = (int)$_GET['reject'];
    $stmt = $pdo->prepare("SELECT o.*, c.owner_id FROM cargo_offers o 
        INNER JOIN cargos c ON o.cargo_id = c.id WHERE o.id = ?");
    $stmt->execute(array($offerId));
    $offer = $stmt->fetch();
    
    if ($offer && ($user['role'] === 'Admin' || $offer['owner_id'] == $user['id'])) {
        $pdo->prepare("UPDATE cargo_offers SET status='rejected' WHERE id=?")->execute(array($offerId));
        
        // ارسال پیام به راننده
        $pdo->prepare("INSERT INTO messages (cargo_id, sender_id, receiver_id, message) VALUES (?,?,?,?)")
            ->execute(array($offer['cargo_id'], $user['id'], $offer['driver_id'], 'پیشنهاد شما برای این بار رد شد.'));
            
        flash('success', 'پیشنهاد رد شد');
    }
    redirect('./cargo-details.php?id=' . $offer['cargo_id']);
 }
// ==========================================
// نمایش لیست
// ==========================================
if ($isDriver) {
    // راننده: پیشنهادهای خودش
    $stmt = $pdo->prepare("SELECT o.*, c.cargo_type, c.origin_city, c.destination_city, 
        c.freight_charge AS base_price, c.status AS cargo_status
        FROM cargo_offers o INNER JOIN cargos c ON o.cargo_id = c.id
        WHERE o.driver_id = ? ORDER BY o.created_at DESC");
    $stmt->execute(array($user['id']));
    $offers = $stmt->fetchAll();
    $pageTitle = 'پیشنهادهای من';
} else {
    // باربری: پیشنهادهای دریافتی
    $stmt = $pdo->prepare("SELECT o.*, c.cargo_type, c.origin_city, c.destination_city,
        c.freight_charge AS base_price, u.full_name AS driver_name, u.license_plate, u.phone AS driver_phone
        FROM cargo_offers o 
        INNER JOIN cargos c ON o.cargo_id = c.id
        INNER JOIN users u ON o.driver_id = u.id
        WHERE " . ($user['role'] === 'Admin' ? '1=1' : 'c.owner_id = ?') . "
        ORDER BY o.created_at DESC");
    $stmt->execute($user['role'] === 'Admin' ? array() : array($user['id']));
    $offers = $stmt->fetchAll();
    $pageTitle = 'پیشنهادات دریافتی';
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
                <strong class="text-success">پیشنهاد: <?= numberFormat($o['price']) ?> تومان</strong>
            </div>
            
            <div class="d-flex gap-2">
                <a href="./cargo-details.php?id=<?= $o['cargo_id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-eye"></i> مشاهده بار
                </a>
                
                <?php if ($isDriver): ?>
                    <?php if ($o['status'] === 'rejected'): ?>
                        <a href="./cargo-offer.php?id=<?= $o['cargo_id'] ?>" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-arrow-repeat"></i> ارسال پیشنهاد مجدد
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($o['status'] === 'pending'): ?>
                        <a href="?accept=<?= $o['id'] ?>" class="btn btn-sm btn-success" 
                           data-confirm="با تایید این پیشنهاد، راننده به بار اختصاص می‌یابد. مطمئنید؟">
                            <i class="bi bi-check-circle"></i> قبول
                        </a>
                        <a href="?reject=<?= $o['id'] ?>" class="btn btn-sm btn-outline-danger" 
                           data-confirm="آیا از رد این پیشنهاد مطمئن هستید؟">
                            <i class="bi bi-x-circle"></i> رد پیشنهاد
                        </a>
                    <?php endif; ?>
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