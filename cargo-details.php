<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$stmt = $pdo->prepare("SELECT c.*, o.full_name AS owner_name, o.phone AS owner_phone,
    d.full_name AS driver_name, d.license_plate AS driver_plate, d.phone AS driver_phone
    FROM cargos c 
    LEFT JOIN users o ON c.owner_id = o.id 
    LEFT JOIN users d ON c.assigned_driver_id = d.id 
    WHERE c.id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();

if (!$cargo) { flash('error','بار یافت نشد'); redirect('./dashboard.php'); }

$user = currentUser();
$canEdit = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'];
$canAssign = in_array($user['role'], array('Admin','FreightCompany'));
$isDriver = $user['role'] === 'Driver' && $cargo['assigned_driver_id'] == $user['id'];

$vi = getVehicleInfo($cargo['vehicle_categories'], $cargo['vehicle_preferences']);
$drivers = $pdo->query("SELECT id, full_name, license_plate FROM users WHERE role='Driver'")->fetchAll();

$pageTitle = 'جزئیات بار';
include __DIR__ . '/../incloads/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <h5>📦 بار #<?= $cargo['id'] ?></h5>
    <span class="badge-soft badge-soft-<?= statusColor($cargo['status']) ?>"><?= statusLabel($cargo['status']) ?></span>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-box-seam"></i> اطلاعات بار</div>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-6"><small class="text-muted">نوع بار</small><div class="fw-bold"><?= e($cargo['cargo_type']) ?></div></div>
            <div class="col-6"><small class="text-muted">وزن</small><div class="fw-bold"><?= e($cargo['weight']) ?> تن</div></div>
            <div class="col-6"><small class="text-muted">ثبت</small><div class="fw-bold"><?= toJalali($cargo['created_at']) ?></div></div>
            <div class="col-6"><small class="text-muted">بارگیری</small><div class="fw-bold"><?= toJalali($cargo['loading_date']) ?></div></div>
        </div>
    </div>
</div>

<?php if ($vi['category_label']): ?>
<div class="card">
    <div class="card-header"><i class="bi bi-truck"></i> خودرو</div>
    <div class="card-body">
        <div class="d-flex align-items-center gap-3">
            <i class="bi <?= $vi['icon'] ?>" style="font-size:2rem;color:<?= $vi['color'] ?>"></i>
            <div>
                <strong><?= e($vi['category_label']) ?></strong><br>
                <span class="badge-soft badge-soft-info"><?= e($vi['subtype_label']) ?></span>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-geo-alt"></i> مسیر و ادرس</div>
    <div class="card-body">
        <div class="cargo-route mb-3">
            <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= e($cargo['origin_city']) ?></span>
            <i class="bi bi-arrow-left"></i>
            <span><i class="bi bi-geo-alt-fill text-success"></i> <?= e($cargo['destination_city']) ?></span>
</div>  
        <div class="images mb-2 rd-2" >
        <?php if ($cargo['origin_lat'] && $cargo['origin_lng']): ?>

            <div class="card">
              <div class="card-header"><i class="bi bi-map"></i> موقعیت روی نقشه</div>
                  <div class="card-body p-0">
        <?php if ($cargo['origin_lat'] && $cargo['destination_lat']): ?>
            <!-- نقشه با هر دو نقطه -->
            <div style="height: 300px; border-radius: 12px; overflow: hidden;">
                <iframe width="100%" height="100%" style="border:0" loading="lazy"
                        src="https://maps.google.com/maps?saddr=<?= $cargo['origin_lat'] ?>,<?= $cargo['origin_lng'] ?>&daddr=<?= $cargo['destination_lat'] ?>,<?= $cargo['destination_lng'] ?>&output=embed&hl=fa">
                </iframe>
            </div>
        <?php else: ?>
            <div style="height: 300px; border-radius: 12px; overflow: hidden;">
                <iframe width="100%" height="100%" style="border:0" loading="lazy"
                        src="https://maps.google.com/maps?q=<?= $cargo['origin_lat'] ?>,<?= $cargo['origin_lng'] ?>&z=13&output=embed&hl=fa">
                </iframe>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($cargo['origin_lat']): ?>
                <a href="https://maps.google.com/?q=<?= $cargo['origin_lat'] ?>,<?= $cargo['origin_lng'] ?>" 
                   target="_blank" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-geo-alt"></i> مبدا در گوگل مپ
                </a>
            <?php endif; ?>
            <?php if ($cargo['destination_lat']): ?>
                <a href="https://maps.google.com/?q=<?= $cargo['destination_lat'] ?>,<?= $cargo['destination_lng'] ?>" 
                   target="_blank" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-geo-alt"></i> مقصد در گوگل مپ
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
   <!-- عکس‌های بار -->
<?php
$stmt = $pdo->prepare("SELECT * FROM cargo_photos WHERE cargo_id = ? ORDER BY created_at DESC LIMIT 6");
$stmt->execute(array($cargo['id']));
$photos = $stmt->fetchAll();
?>
<?php if ($photos): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-images"></i> عکس‌های بار (<?= count($photos) ?>)</span>
        <a href="cargo-photos.php?id=<?= $cargo['id'] ?>" class="btn btn-sm btn-outline-primary">
            همه عکس‌ها
        </a>
    </div>
    <div class="card-body">
        <div class="photo-grid">
            <?php foreach ($photos as $p): ?>
                <div class="photo-item">
                    <a href="<?= BASE_URL ?>./uploads/cargo/<?= $cargo['id'] ?>/<?= e($p['photo_path']) ?>" target="_blank">
                        <img src="<?= BASE_URL ?>./uploads/cargo/<?= $cargo['id'] ?>/<?= e($p['photo_path']) ?>" 
                             loading="lazy" alt="عکس بار">
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>


       <div class="small sd-2">
         <?php if ($cargo['sender_phone']): ?>
            <div class="small mb-2"><strong>تلفن مبدا:</strong> <?= e($cargo['sender_phone']) ?></div>
        <?php endif; ?>
        <?php if ($cargo['origin_postal_code']): ?>
            <div class="small mb-2"><strong>کدپستی مبدا:</strong> <?= e($cargo['origin_postal_code']) ?></div>
        <?php endif; ?>
        </div>
       
         <?php if ($cargo['receiver_phone']): ?>
            <div class="small mb-2"><strong>تلفن مقصد:</strong> <?= e($cargo['receiver_phone']) ?></div>
        <?php endif; ?>
        <?php if ($cargo['destination_postal_code']): ?>
            <div class="small"><strong>کدپستی مقصد:</strong> <?= e($cargo['destination_postal_code']) ?></div>
        <?php endif; ?>
        
        <?php if ($cargo['origin_lat'] && $cargo['origin_lng']): ?>
            <a href="https://maps.google.com/?q=<?= $cargo['origin_lat'] ?>,<?= $cargo['origin_lng'] ?>" 
               target="_blank" class="btn btn-sm btn-outline-danger mt-2">
                <i class="bi bi-map"></i> مبدا روی نقشه
            </a>
        <?php endif; ?>
        <?php if ($cargo['destination_lat'] && $cargo['destination_lng']): ?>
            <a href="https://maps.google.com/?q=<?= $cargo['destination_lat'] ?>,<?= $cargo['destination_lng'] ?>" 
               target="_blank" class="btn btn-sm btn-outline-success mt-2">
                <i class="bi bi-map"></i> مقصد روی نقشه
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-people"></i> طرفین قرارداد</div>
    <div class="card-body">
        <div class="border rounded p-3 mb-3">
            <h6 class="text-primary"><i class="bi bi-box"></i> صاحب بار</h6>
            <p class="mb-1 fw-bold"><?= e($cargo['owner_name']) ?></p>
            <p class="mb-0 text-muted small" dir="ltr"><?= e($cargo['sender_phone']) ?></p>
        </div>
        <?php if ($cargo['driver_name']): ?>
        <div class="border rounded p-3">
            <h6 class="text-primary"><i class="bi bi-truck"></i> راننده</h6>
            <p class="mb-1 fw-bold"><?= e($cargo['driver_name']) ?></p>
            <p class="mb-1 text-muted small">پلاک: <?= e($cargo['driver_plate'] ?: '-') ?></p>
            <p class="mb-0 text-muted small" dir="ltr"><?= e($cargo['driver_phone'] ?: '-') ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-cash-coin"></i> مالی</div>
    <div class="card-body">
        <div class="d-flex justify-content-between mb-2">
            <span>کرایه:</span>
            <?php if ($cargo['is_negotiable']): ?>
                <strong class="text-info">💰 توافقی</strong>
            <?php else: ?>
                <strong class="text-success fs-5"><?= numberFormat($cargo['freight_charge']) ?> تومان</strong>
            <?php endif; ?>
        </div>
        <?php if ($cargo['insurance_amount']): ?>
        <div class="d-flex justify-content-between">
            <span>بیمه:</span>
            <span><?= numberFormat($cargo['insurance_amount']) ?> تومان</span>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($cargo['description']): ?>
<div class="card">
    <div class="card-header"><i class="bi bi-file-text"></i> توضیحات</div>
    <div class="card-body"><p class="mb-0"><?= nl2br(e($cargo['description'])) ?></p></div>
</div>
<?php endif; ?>

<div class="d-grid gap-2 mb-3">
    <a href="./cargo-waybill.php?id=<?= $cargo['id'] ?>" class="btn btn-primary">
        <i class="bi bi-file-earmark-text"></i> بارنامه
    </a>
   <a href="cargo-photos.php?id=<?= $cargo['id'] ?>" class="btn btn-outline-primary">
    <i class="bi bi-images"></i> مدیریت عکس‌ها
</a>
    <?php if ($cargo['assigned_driver_id'] && ($cargo['owner_id'] == $user['id'] || $cargo['assigned_driver_id'] == $user['id'])): ?>
        <a href="./direct-chat.php?cargo=<?= $cargo['id'] ?>&user=<?= $cargo['assigned_driver_id'] == $user['id'] ? $cargo['owner_id'] : $cargo['assigned_driver_id'] ?>" 
           class="btn btn-outline-info">
            <i class="bi bi-chat-dots"></i> گفتگو
        </a>
    <?php endif; ?>
    <?php if ($user['role'] === 'Driver' && $cargo['status'] === 'Active' && !$cargo['assigned_driver_id']): ?>
        <a href="./cargo-offer.php?id=<?= $cargo['id'] ?>" class="btn btn-success">
            <i class="bi bi-tag"></i> ارسال پیشنهاد
        </a>
    <?php endif; ?>
    <?php if ($cargo['owner_id'] == $user['id'] && !$cargo['is_negotiable'] && $cargo['status'] !== 'Cancelled'): ?>
        <a href="./cargo-pay.php?id=<?= $cargo['id'] ?>" class="btn btn-warning">
            <i class="bi bi-credit-card"></i> پرداخت کرایه
        </a>
    <?php endif; ?>
    <?php if ($canEdit): ?>
        <a href="./cargo-edit.php?id=<?= $cargo['id'] ?>" class="btn btn-outline-warning">
            <i class="bi bi-pencil"></i> ویرایش
        </a>
    <?php endif; ?>
    <?php if ($user['role'] === 'Admin' || $cargo['owner_id'] == $user['id']): ?>
        <?php if ($cargo['status'] !== 'Delivered'): ?>
            <a href="./cargo-deliver.php?id=<?= $cargo['id'] ?>" class="btn btn-success" data-confirm="مطمئنید؟">
                <i class="bi bi-check-circle"></i> تحویل شد
            </a>
        <?php endif; ?>
        <a href="./cargo-delete.php?id=<?= $cargo['id'] ?>" class="btn btn-outline-danger" data-confirm="از حذف مطمئنید؟">
            <i class="bi bi-trash"></i> حذف
        </a>
    <?php endif; ?>
</div>

<?php if ($canAssign): ?>
<div class="card">
    <div class="card-header bg-info text-white"><i class="bi bi-person-plus"></i> اختصاص راننده</div>
    <div class="card-body">
        <form method="post" action="./cargo-assign.php">
            <input type="hidden" name="cargo_id" value="<?= $cargo['id'] ?>">
            <div class="mb-3">
                <label class="form-label">راننده</label>
                <select name="driver_id" class="form-select">
                    <option value="">انتخاب کنید</option>
                    <?php foreach ($drivers as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $cargo['assigned_driver_id']==$d['id']?'selected':'' ?>>
                            <?= e($d['full_name']) ?> <?= $d['license_plate']?' - '.e($d['license_plate']):'' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">وضعیت</label>
                <select name="status" class="form-select">
                    <?php foreach (array('Active'=>'فعال','InTransit'=>'در حال حمل','Delivered'=>'تحویل شده','Cancelled'=>'لغو شده') as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= $cargo['status']===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-info w-100">ثبت</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isDriver): ?>
<div class="card">
    <div class="card-header bg-warning"><i class="bi bi-arrow-repeat"></i> به‌روزرسانی</div>
    <div class="card-body">
        <form method="post" action="./cargo-assign.php">
            <input type="hidden" name="cargo_id" value="<?= $cargo['id'] ?>">
            <input type="hidden" name="driver_id" value="<?= $user['id'] ?>">
            <select name="status" class="form-select mb-2">
                <option value="InTransit" <?= $cargo['status']==='InTransit'?'selected':'' ?>>در حال حمل</option>
                <option value="Delivered" <?= $cargo['status']==='Delivered'?'selected':'' ?>>تحویل شده</option>
            </select>
            <button type="submit" class="btn btn-warning w-100">به‌روزرسانی</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../incloads/footer.php'; ?>