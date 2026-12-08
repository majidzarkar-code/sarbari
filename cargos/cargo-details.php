<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$stmt = $pdo->prepare("SELECT c.*, 
    o.full_name AS owner_name, 
    o.phone AS owner_phone,
    d.full_name AS driver_name, 
    d.license_plate AS driver_plate, 
    d.phone AS driver_phone,
    d.national_id AS driver_national_id,
    d.smart_card AS driver_smart_card,
    d.city AS driver_city
    FROM cargos c 
    LEFT JOIN users o ON c.owner_id = o.id 
    LEFT JOIN users d ON c.assigned_driver_id = d.id 
    WHERE c.id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();

if (!$cargo) { flash('error','بار یافت نشد'); redirect('/../dashboard.php'); }

$user = currentUser();

// --- بررسی سطح دسترسی برای مشاهده ---
$isOwner = ($cargo['owner_id'] == $user['id']);
$isDriver = ($user['role'] === 'Driver');
$isAdmin = ($user['role'] === 'Admin');

// شرکت باربری هم بتواند ببیند (اصلاح منطقی)
$isFreightCompany = in_array($user['role'], array('FreightCompany', 'CargoOwner'));

// بررسی تکمیل پروفایل راننده (اصلاح ریدایرکت)
if ($isDriver) {
    if (!isDriverProfileComplete($pdo, $user['id'])) {
        flash('error', 'لطفاً برای مشاهده جزئیات بار، ابتدا پروفایل خود را تکمیل کنید.');
        $_SESSION['redirect_after_profile'] = './cargo-details.php?id=' . $cargo['id'];
        redirect('/cargos/driver-profile.php');
    }
}

// اگر کاربر هیچ کدام از این نقش‌ها را نداشته باشد، دسترسی ندارد
if (!$isOwner && !$isDriver && !$isAdmin && !$isFreightCompany) {
    flash('error', 'شما مجاز به مشاهده این بار نیستید.');
    redirect('/../dashboard.php');
}

// طبق درخواست: فقط ثبت‌کننده بار (یا ادمین) دسترسی ویرایش و اختصاص دارد
$canEdit = $isOwner || $isAdmin; 
$canAssign = in_array($user['role'], array('Admin','FreightCompany', 'CargoOwner'));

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
        
        <?php if ($cargo['owner_id'] == $user['id'] && !$cargo['is_negotiable'] && $cargo['status'] !== 'Cancelled'): ?>
        <a href="cargo-photos.php?id=<?= $cargo['id'] ?>" class="btn btn-sm btn-outline-primary">
            همه عکس‌ها
        </a>
        <?php endif; ?>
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
        
        </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-people"></i> طرفین قرارداد</div>
    <div class="card-body">
        <div class="border rounded p-3 mb-3">
            <h6 class="text-primary"><i class="bi bi-box"></i> ثبت کننده بار</h6>
            <p class="mb-1 fw-bold"><?= e($cargo['owner_name']) ?></p>
            <p class="mb-0 text-muted small" dir="ltr"><?= e($cargo['owner_phone']) ?></p>
        </div>
        <?php if ($cargo['driver_name']): ?>
        <div class="border rounded p-3">
            <h6 class="text-primary"><i class="bi bi-truck"></i> راننده</h6>
            <p class="mb-1 fw-bold"><?= e($cargo['driver_name']) ?></p>
            <p class="mb-1 text-muted small">پلاک: <?= e($cargo['driver_plate'] ?: '-') ?></p>
            <p class="mb-0 text-muted small" dir="ltr"><?= e($cargo['driver_phone'] ?: '-') ?></p>
            <p class="mb-1 text-muted small">شماره هوشمند : <?= e($cargo['driver_smart_card'] ?: '-') ?></p>
            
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
    <?php if ($cargo['owner_id'] == $user['id'] && !$cargo['is_negotiable'] && $cargo['status'] !== 'Cancelled'): ?>
        <a href="cargo-photos.php?id=<?= $cargo['id'] ?>" class="btn btn-outline-primary">
    <i class="bi bi-images"></i> مدیریت عکس‌ها
</a>
    <?php endif; ?>
    <?php if ($cargo['assigned_driver_id'] && ($cargo['owner_id'] == $user['id'] || $cargo['assigned_driver_id'] == $user['id'])): ?>
        <a href="./direct-chat.php?cargo=<?= $cargo['id'] ?>&user=<?= $cargo['assigned_driver_id'] == $user['id'] ? $cargo['owner_id'] : $cargo['assigned_driver_id'] ?>" 
           class="btn btn-outline-info">
            <i class="bi bi-chat-dots"></i> گفتگو
        </a>
    <?php endif; ?>
 <?php if (!$isOwner && $cargo['status'] === 'Active' && !$cargo['assigned_driver_id']): ?>
    <a href="./cargo-offer.php?id=<?= $cargo['id'] ?>" class="btn btn-success">
        <i class="bi bi-tag"></i> ارسال پیشنهاد قیمت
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
    <!-- گزینه ثبت دوباره بار -->
    <a href="./cargo-create.php?repost=<?= $cargo['id'] ?>" class="btn btn-outline-primary">
        <i class="bi bi-arrow-repeat"></i> ثبت دوباره بار
    </a>
<?php endif; ?>
</div>

<!-- در بخش نمایش اطلاعات راننده (بعد از کارت طرفین قرارداد) این را اضافه کنید -->
<?php if ($cargo['assigned_driver_id']): ?>
<div class="card">
    <div class="card-header bg-light"><i class="bi bi-truck"></i> اطلاعات خودرو و راننده (مخصوص بارنامه)</div>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-6"><small class="text-muted">نام راننده:</small> <div class="fw-bold"><?= e($cargo['driver_name']) ?></div></div>
            <div class="col-6"><small class="text-muted">کد ملی:</small> <div class="fw-bold" dir="ltr"><?= e($cargo['waybill_driver_national_id'] ?: '-') ?></div></div>
            <div class="col-6"><small class="text-muted">شماره پلاک خودرو:</small> <div class="fw-bold"><?= e($cargo['driver_plate'] ?: '-') ?></div></div>
            <div class="col-6"><small class="text-muted">شماره هوشمند/گواهینامه:</small> <div class="fw-bold" dir="ltr"><?= e($cargo['waybill_smart_card'] ?: '-') ?></div></div>
        </div>
    </div>
</div>
<?php endif; ?>

  <!-- لیست پیشنهادات دریافتی (فقط برای صاحب بار) -->
<?php if ($isOwner && $cargo['status'] === 'Active' && !$cargo['assigned_driver_id']): ?>
    <?php
    $stmtOffers = $pdo->prepare("SELECT o.*, u.full_name, u.phone, u.license_plate 
                                FROM cargo_offers o 
                                JOIN users u ON o.driver_id = u.id 
                                WHERE o.cargo_id = ? AND o.status = 'pending' 
                                ORDER BY o.price ASC");
    $stmtOffers->execute(array($cargo['id']));
    $offers = $stmtOffers->fetchAll();
    ?>
    
    <?php if ($offers): ?>
        <div class="card border-success mb-3">
            <div class="card-header bg-success text-white">
                <i class="bi bi-tags"></i> پیشنهادهای دریافتی (<?= count($offers) ?>)
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($offers as $off): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= e($off['full_name']) ?></strong> 
                                <?php if ($off['license_plate']): ?>
                                    <span class="badge bg-secondary ms-1"><?= e($off['license_plate']) ?></span>
                                <?php endif; ?>
                                <br>
                                <small class="text-muted">قیمت پیشنهادی: <strong class="text-success"><?= numberFormat($off['price']) ?> تومان</strong></small>
                                <?php if ($off['description']): ?>
                                    <br><small class="text-muted">توضیحات: <?= e($off['description']) ?></small>
                                <?php endif; ?>
                            </div>
                           <a href="./cargo-offers.php?accept=<?= $off['id'] ?>" 
   class="btn btn-sm btn-success" 
   data-confirm="با تایید این پیشنهاد، این راننده به بار اختصاص یافته و کرایه به این مبلغ تغییر می‌کند. مطمئنید؟">
    <i class="bi bi-check2-circle"></i> تایید و اختصاص راننده
</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
 <!-- فرم اختصاص راننده (فقط برای ثبت کننده بار) -->

<!-- فرم اختصاص راننده (فقط برای ثبت کننده بار) -->
<?php if ($canAssign): ?>
<div class="card">
    <div class="card-header bg-info text-white"><i class="bi bi-person-plus"></i> اختصاص راننده و ثبت اطلاعات بارنامه</div>
    <div class="card-body">
        <form method="post" action="./cargo-assign.php" id="assignForm">
            <input type="hidden" name="cargo_id" value="<?= $cargo['id'] ?>">
            
            <div class="mb-3">
                <label class="form-label fw-bold">استعلام راننده <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" id="driver_identifier" class="form-control" placeholder="کد ملی یا شماره هوشمند راننده را وارد کنید...">
                    <button type="button" class="btn btn-primary" onclick="lookupDriver()">
                        <i class="bi bi-search"></i> استعلام
                    </button>
                </div>
                <div id="driver_lookup_message" class="mt-2 small"></div>
            </div>

            <!-- بخش نمایش اطلاعات راننده پس از استعلام موفق -->
            <div id="driver_info_box" style="display:none;" class="border rounded p-3 bg-light mb-3">
                <h6 class="text-success mb-3"><i class="bi bi-check-circle-fill"></i> راننده یافت شد و پروفایل او تکمیل است</h6>
                <div class="row g-2 mb-3">
                    <div class="col-6"><small class="text-muted">نام راننده:</small> <div class="fw-bold" id="disp_name"></div></div>
                    <div class="col-6"><small class="text-muted">تلفن:</small> <div class="fw-bold" id="disp_phone" dir="ltr"></div></div>
                    <div class="col-6"><small class="text-muted">پلاک خودرو:</small> <div class="fw-bold" id="disp_plate"></div></div>
                    <div class="col-6"><small class="text-muted">شماره هوشمند:</small> <div class="fw-bold" id="disp_smart" dir="ltr"></div></div>
                </div>
                
                <!-- فیلدهای مخفی برای ارسال به سرور -->
                <input type="hidden" name="driver_id" id="hidden_driver_id">
                <input type="hidden" name="waybill_truck_plate" id="hidden_plate">
                <input type="hidden" name="waybill_driver_national_id" id="hidden_national">
                <input type="hidden" name="waybill_smart_card" id="hidden_smart">
            </div>

            <div class="mb-3">
                <label class="form-label">وضعیت بار</label>
                <select name="status" class="form-select">
                    <?php foreach (array('Active'=>'فعال','InTransit'=>'در حال حمل','Delivered'=>'تحویل شده','Cancelled'=>'لغو شده') as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= $cargo['status']===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-info w-100" id="submitDriverBtn" disabled>
                <i class="bi bi-check2-circle"></i> ثبت نهایی راننده و اطلاعات بارنامه
            </button>
        </form>
    </div>
</div>

<script>
function lookupDriver() {
    let identifier = document.getElementById('driver_identifier').value.trim();
    let msgBox = document.getElementById('driver_lookup_message');
    let infoBox = document.getElementById('driver_info_box');
    let submitBtn = document.getElementById('submitDriverBtn');
    
    if (!identifier) {
        msgBox.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle"></i> لطفاً کد ملی یا شماره هوشمند را وارد کنید.</span>';
        return;
    }

    msgBox.innerHTML = '<span class="text-primary"><i class="bi bi-hourglass-split"></i> در حال استعلام از دیتابیس...</span>';
    infoBox.style.display = 'none';
    submitBtn.disabled = true;

    let formData = new FormData();
    formData.append('identifier', identifier);

    fetch('./driver-lookup.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            msgBox.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> راننده با موفقیت پیدا شد.</span>';
            infoBox.style.display = 'block';
            submitBtn.disabled = false;
            
            // پر کردن فیلدهای نمایشی
            document.getElementById('disp_name').textContent = data.driver.full_name;
            document.getElementById('disp_phone').textContent = data.driver.phone;
            document.getElementById('disp_plate').textContent = data.driver.license_plate;
            document.getElementById('disp_smart').textContent = data.driver.smart_card;
            
            // پر کردن فیلدهای مخفی برای ارسال به فرم
            document.getElementById('hidden_driver_id').value = data.driver.id;
            document.getElementById('hidden_plate').value = data.driver.license_plate;
            document.getElementById('hidden_national').value = data.driver.national_id;
            document.getElementById('hidden_smart').value = data.driver.smart_card;
        } else {
            // در صورت خطا (عدم وجود یا ناقص بودن پروفایل)
            msgBox.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle"></i> ${data.message}</span>`;
        }
    })
    .catch(err => {
        msgBox.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle"></i> خطا در ارتباط با سرور.</span>';
    });
}
</script>
<?php endif; ?>