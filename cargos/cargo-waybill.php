<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$stmt = $pdo->prepare("SELECT c.*, o.full_name AS owner_name, o.phone AS owner_phone, o.company_name AS owner_company , 
    d.full_name AS driver_name, d.license_plate AS driver_plate, d.phone AS driver_phone
    FROM cargos c 
    LEFT JOIN users o ON c.owner_id = o.id 
    LEFT JOIN users d ON c.assigned_driver_id = d.id 
    WHERE c.id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();

if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$user = currentUser();
$canView = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'] || $cargo['assigned_driver_id'] == $user['id'];
if (!$canView) { flash('error','دسترسی غیرمجاز'); redirect('/dashboard.php'); }

$vi = getVehicleInfo($cargo['vehicle_categories'], $cargo['vehicle_preferences']);
$wbNumber = waybillNumber($cargo['id']);

$pageTitle = 'بارنامه';
include __DIR__ . '/../incloads/header.php';
?>

<div class="d-flex justify-content-between mb-3 no-print">
    <h5><i class="bi bi-file-text"></i> بارنامه</h5>
    <div>
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> چاپ</button>
        <a href="./cargo-details.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm">بازگشت</a>
    </div>
</div>

<div class="waybill-paper">
    <div class="waybill-header">
        <h3><i class="bi bi-truck"></i> اطلاعات حمل و نقل بار</h3>
        <p class="small mb-1"><?= SITE_NAME ?></p>
        <div class="waybill-number">شماره: <span dir="ltr"><?= e($wbNumber) ?></span></div>
        <p class="small mt-2 mb-0">تاریخ صدور: <?= toJalali($cargo['created_at']) ?></p>
    </div>
    
    <div class="waybill-section">
        <h6><i class="bi bi-box-seam"></i> اطلاعات بار</h6>
        <table class="waybill-table">
            <tr><td>نوع بار</td><td><strong><?= e($cargo['cargo_type']) ?></strong></td></tr>
            <tr><td>وزن</td><td><?= e($cargo['weight']) ?> تن</td></tr>
            <?php if ($vi['category_label']): ?>
            <tr><td>خودرو</td><td><?= e($vi['category_label']) ?> - <?= e($vi['subtype_label']) ?></td></tr>
            <?php endif; ?>
            <tr><td>تاریخ بارگیری</td><td><?= toJalali($cargo['loading_date']) ?></td></tr>
        </table>
    </div>
    
    <div class="waybill-section">
        <h6><i class="bi bi-geo-alt"></i> فرستنده و گیرنده</h6>
        <table class="waybill-table">
            <tr><td style="color:blueviolet;font-style: blond;">مبدا: <strong><?= e($cargo['origin_city']?: '-') ?></strong>
        </td></tr>
        <tr><td>فرستنده: <?php if ($cargo['sender_name']): ?><strong><?= e($cargo['sender_name']?: '-') ?></strong></td>
            <?php endif; ?>
            <td><small><?= e($cargo['origin_address']) ?></small></td>
            
            <tr><td><strong>تلفن فرستنده: </strong></td>
            <td><?= e($cargo['sender_phone'] ?: $cargo['owner_phone']) ?></td>
        </tr>
             <tr><td style="color:blueviolet;font-style: blond;">مقصد: <strong><?= e($cargo['destination_city']?: '-') ?></strong>
        </td></tr>
        <tr><td>گیرنده:  <?php if ($cargo['receiver_name']): ?><strong><?= e($cargo['receiver_name']?: '-') ?></strong></td>
            <?php endif; ?>
            <td><small><?= e($cargo['destination_address']) ?></small></td>
            
            <tr><td><strong>تلفن گیرنده: </strong></td>
            <td><?= e($cargo['receiver_phone'] ?: $cargo['owner_phone']) ?></td>
        </tr>
        </table>
    </div>
    
    <div class="waybill-section">
        <h6><i class="bi bi-people"> </i> ثبت کننده اگهی:</h6>
        <table class="waybill-table">
            <tr><td>نام اگهی گذار: </td><td><?= e($cargo['owner_name'] ) ?></td></tr>
            <tr><td>نام کمپانی(شرکت , باربری): <small><?=  e($cargo['owner_company']) ?></small></td>
            <td>تلفن اگهی گذار: <?= e($cargo['receiver_phone'] ?: '-') ?></td></tr>
        </table>
    </div>
    
    <?php if ($cargo['driver_name']): ?>
    <div class="waybill-section">
        <h6><i class="bi bi-person-badge"></i> راننده</h6>
        <table class="waybill-table">
            <tr><td>نام</td><td><?= e($cargo['driver_name']) ?></td></tr>
            <tr><td>پلاک</td><td><?= e($cargo['driver_plate'] ?: '-') ?></td></tr>
            <tr><td>تلفن</td><td><?= e($cargo['driver_phone'] ?: '-') ?></td></tr>
        </table>
    </div>
    <?php endif; ?>
    
    <div class="waybill-section">
        <h6><i class="bi bi-cash-coin"></i> مالی</h6>
        <table class="waybill-table">
            <tr><td>کرایه</td><td>
                <?php if ($cargo['is_negotiable']): ?>
                    <strong class="text-info">توافقی</strong>
                <?php else: ?>
                    <strong class="text-success"><?= numberFormat($cargo['freight_charge']) ?> تومان</strong>
                <?php endif; ?>
            </td></tr>
            <?php if ($cargo['insurance_amount']): ?>
            <tr><td>بیمه</td><td><?= numberFormat($cargo['insurance_amount']) ?> تومان</td></tr>
            <?php endif; ?>
        </table>
    </div>
    
    <div class="waybill-signatures">
        <div class="signature-box"><div>امضاء فرستنده</div><div class="line"></div></div>
        <div class="signature-box"><div>امضاء راننده</div><div class="line"></div></div>
        <div class="signature-box"><div>امضاء گیرنده</div><div class="line"></div></div>
    </div>
    
    <p class="text-center small text-muted mt-4 mb-0">اطلاعات این بارنامه قراردادی بین صاحب بار و راننده هست به صورت الکترونیکی  صادر شده است و این سایت نسبت به این قرارداد و مفاد ان هیچ مسِؤلیتی ندارد.</p>
</div>

<?php include __DIR__ . '/../incloads/footer.php'; ?>