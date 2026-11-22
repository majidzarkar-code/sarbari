<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute(array($id));
$cargo = $stmt->fetch();
if (!$cargo) { flash('error','بار یافت نشد'); redirect('/dashboard.php'); }

$user = currentUser();
$canEdit = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'];
if (!$canEdit) { flash('error','دسترسی غیرمجاز'); redirect('./cargo-details.php?id=' . $id); }

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cargoType = trim(isset($_POST['cargo_type']) ? $_POST['cargo_type'] : '');
    $weight = (float)(isset($_POST['weight']) ? $_POST['weight'] : 0);
    $originCity = trim(isset($_POST['origin_city']) ? $_POST['origin_city'] : '');
    $destinationCity = trim(isset($_POST['destination_city']) ? $_POST['destination_city'] : '');
    $originAddress = trim(isset($_POST['origin_address']) ? $_POST['origin_address'] : '');
    $destAddress = trim(isset($_POST['destination_address']) ? $_POST['destination_address'] : '');
    $originPostal = trim(isset($_POST['origin_postal_code']) ? $_POST['origin_postal_code'] : '');
    $destPostal = trim(isset($_POST['destination_postal_code']) ? $_POST['destination_postal_code'] : '');
    $freight = (float)(isset($_POST['freight_charge']) ? $_POST['freight_charge'] : 0);
    $insurance = (float)(isset($_POST['insurance_amount']) ? $_POST['insurance_amount'] : 0);
    $negotiable = isset($_POST['is_negotiable']) ? 1 : 0;
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $senderName = trim(isset($_POST['sender_name']) ? $_POST['sender_name'] : '');
    $senderPhone = trim(isset($_POST['sender_phone']) ? $_POST['sender_phone'] : '');
    $receiverName = trim(isset($_POST['receiver_name']) ? $_POST['receiver_name'] : '');
    $receiverPhone = trim(isset($_POST['receiver_phone']) ? $_POST['receiver_phone'] : '');
    $category = isset($_POST['category']) ? $_POST['category'] : '';
    $subtype = isset($_POST['subtype']) ? $_POST['subtype'] : '';
    $loadingJalali = trim(isset($_POST['loading_date_jalali']) ? $_POST['loading_date_jalali'] : '');
    $loadingDate = jalaliToDate($loadingJalali);
    
    if (empty($cargoType)) $errors[] = 'نوع بار الزامی';
    if (empty($originCity)) $errors[] = 'شهر مبدا الزامی';
    if (empty($destinationCity)) $errors[] = 'شهر مقصد الزامی';
    
    $structure = getVehicleStructure();
    if (!isset($structure[$category]) || !isset($structure[$category]['subtypes'][$subtype])) {
        $errors[] = 'خودرو نامعتبر';
    }
    
    if (empty($errors)) {
        $vehicleTypeMap = array('Sedan'=>'LightTruck','Pickup'=>'LightTruck',
            'LightTruck'=>'MediumTruck','Truck'=>'HeavyTruck','Trailer'=>'Trailer');
        $vehicleType = isset($vehicleTypeMap[$category]) ? $vehicleTypeMap[$category] : 'MediumTruck';
        
        $stmt = $pdo->prepare("UPDATE cargos SET 
            cargo_type=?, weight=?, vehicle_type=?, origin_city=?, destination_city=?,
            origin_address=?, destination_address=?, origin_postal_code=?, destination_postal_code=?,
            freight_charge=?, insurance_amount=?, loading_date=?, description=?,
            sender_name=?, sender_phone=?, receiver_name=?, receiver_phone=?,
            vehicle_preferences=?, vehicle_categories=?, is_negotiable=?
            WHERE id=?");
        $stmt->execute(array(
            $cargoType, $weight, $vehicleType, $originCity, $destinationCity,
            $originAddress ?: null, $destAddress ?: null, $originPostal ?: null, $destPostal ?: null,
            $freight, $insurance ?: null, $loadingDate, $description ?: null,
            $senderName ?: null, $senderPhone ?: null, $receiverName ?: null, $receiverPhone ?: null,
            $subtype, $category, $negotiable, $id
        ));
        
        flash('success', 'بار ویرایش شد');
        redirect('./cargo-details.php?id=' . $id);
    }
}

$structure = getVehicleStructure();
$pageTitle = 'ویرایش بار';
include __DIR__ . '/../incloads/header.php';
?>

<h5 class="mb-3"><i class="bi bi-pencil text-warning"></i> ویرایش بار #<?= $id ?></h5>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post">
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12"><label class="form-label">نوع بار *</label>
                    <input type="text" name="cargo_type" class="form-control" value="<?= e($cargo['cargo_type']) ?>" required></div>
                <div class="col-12"><label class="form-label">وزن (تن) *</label>
                    <input type="number" step="0.1" name="weight" class="form-control" value="<?= e($cargo['weight']) ?>" required></div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><i class="bi bi-truck"></i> خودرو</div>
        <div class="card-body">
            <div class="category-radios">
                <?php foreach ($structure as $k => $c): ?>
                    <label class="category-radio-card">
                        <input type="radio" name="category" value="<?= $k ?>" class="category-radio" required 
                               <?= $cargo['vehicle_categories']===$k?'checked':'' ?>>
                        <div class="category-content" style="border-color:<?= $c['color'] ?>">
                            <i class="bi <?= $c['icon'] ?>" style="color:<?= $c['color'] ?>"></i>
                            <strong><?= $c['label'] ?></strong>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
            <div id="subtypeSection" style="display:none;margin-top:20px">
                <div id="subtypeContainer" class="subtype-radios"></div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6"><label class="form-label">مبدا *</label>
                    <input type="text" name="origin_city" class="form-control" value="<?= e($cargo['origin_city']) ?>" required></div>
                <div class="col-6"><label class="form-label">مقصد *</label>
                    <input type="text" name="destination_city" class="form-control" value="<?= e($cargo['destination_city']) ?>" required></div>
                <div class="col-12"><label class="form-label">آدرس مبدا</label>
                    <textarea name="origin_address" class="form-control" rows="2"><?= e($cargo['origin_address']) ?></textarea></div>
                <div class="col-12"><label class="form-label">آدرس مقصد</label>
                    <textarea name="destination_address" class="form-control" rows="2"><?= e($cargo['destination_address']) ?></textarea></div>
                <div class="col-6"><label class="form-label">کدپستی مبدا</label>
                    <input type="text" name="origin_postal_code" class="form-control" value="<?= e($cargo['origin_postal_code']) ?>"></div>
                <div class="col-6"><label class="form-label">کدپستی مقصد</label>
                    <input type="text" name="destination_postal_code" class="form-control" value="<?= e($cargo['destination_postal_code']) ?>"></div>
                <div class="col-6"><label class="form-label">کرایه (تومان)</label>
                    <input type="number" name="freight_charge" class="form-control" value="<?= e($cargo['freight_charge']) ?>"></div>
                <div class="col-6"><label class="form-label">بیمه (تومان)</label>
                    <input type="number" name="insurance_amount" class="form-control" value="<?= e($cargo['insurance_amount']) ?>"></div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_negotiable" value="1" 
                               <?= $cargo['is_negotiable']?'checked':'' ?> id="negEdit">
                        <label class="form-check-label" for="negEdit">کرایه توافقی</label>
                    </div>
                </div>
                <div class="col-12"><label class="form-label">تاریخ بارگیری</label>
                    <input type="text" name="loading_date_jalali" class="form-control jalali-date" 
                           value="<?= e(toJalaliInput($cargo['loading_date'])) ?>"></div>
                <div class="col-6"><label class="form-label">نام فرستنده</label>
                    <input type="text" name="sender_name" class="form-control" value="<?= e($cargo['sender_name']) ?>"></div>
                <div class="col-6"><label class="form-label">تلفن فرستنده</label>
                    <input type="tel" name="sender_phone" class="form-control" value="<?= e($cargo['sender_phone']) ?>"></div>
                <div class="col-6"><label class="form-label">نام گیرنده</label>
                    <input type="text" name="receiver_name" class="form-control" value="<?= e($cargo['receiver_name']) ?>"></div>
                <div class="col-6"><label class="form-label">تلفن گیرنده</label>
                    <input type="tel" name="receiver_phone" class="form-control" value="<?= e($cargo['receiver_phone']) ?>"></div>
                <div class="col-12"><label class="form-label">توضیحات</label>
                    <textarea name="description" class="form-control" rows="3"><?= e($cargo['description']) ?></textarea></div>
            </div>
        </div>
    </div>
    
    <div class="d-grid gap-2 mb-3">
        <button type="submit" class="btn btn-warning btn-lg"><i class="bi bi-check-circle"></i> ذخیره</button>
        <a href="./cargo-details.php?id=<?= $id ?>" class="btn btn-outline-secondary">انصراف</a>
    </div>
</form>

<script>
var vehicleData = <?= json_encode($structure, JSON_UNESCAPED_UNICODE) ?>;
var oldSub = <?= json_encode($cargo['vehicle_preferences']) ?>;
var oldCat = <?= json_encode($cargo['vehicle_categories']) ?>;

function renderSubtypes(catKey) {
    var sec = document.getElementById('subtypeSection');
    var cont = document.getElementById('subtypeContainer');
    if (!catKey || !vehicleData[catKey]) { sec.style.display='none'; return; }
    cont.innerHTML = '';
    var subs = vehicleData[catKey].subtypes;
    Object.keys(subs).forEach(function(k) {
        var l = document.createElement('label');
        l.className = 'subtype-radio-card';
        l.innerHTML = '<input type="radio" name="subtype" value="'+k+'" required '+(oldSub===k?'checked':'')+'><div class="subtype-content">'+subs[k]+'</div>';
        cont.appendChild(l);
    });
    sec.style.display = 'block';
}

document.querySelectorAll('.category-radio').forEach(function(r) {
    r.addEventListener('change', function() { if (this.checked) renderSubtypes(this.value); });
});
if (oldCat) renderSubtypes(oldCat);
</script>

<?php include __DIR__ . '/../incloads/footer.php'; ?>