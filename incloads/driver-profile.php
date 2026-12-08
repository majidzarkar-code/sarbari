<?php
require_once __DIR__ . '/../init.php';
requireRole('Driver'); // فقط راننده به این صفحه دسترسی دارد

$user = currentUser();
$structure = getVehicleStructure();
$errors = array();

// دریافت اطلاعات فعلی راننده
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute(array($user['id']));
$driverData = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $city = trim($_POST['city']);
    $address = trim($_POST['address']);
    $national_id = trim($_POST['national_id']);
    $smart_card = trim($_POST['smart_card']);
    $license_plate = trim($_POST['license_plate']);
    $category = $_POST['category'];
    $subtype = $_POST['subtype'];

    // اعتبارسنجی
    if (empty($city)) $errors[] = 'شهر الزامی است';
    if (empty($address)) $errors[] = 'آدرس الزامی است';
    if (!preg_match('/^\d{10}$/', $national_id)) $errors[] = 'کد ملی باید ۱۰ رقم باشد';
    if (empty($smart_card)) $errors[] = 'شماره هوشمند الزامی است';
    if (empty($license_plate)) $errors[] = 'شماره پلاک خودرو الزامی است';
    if (!isset($structure[$category])) $errors[] = 'دسته خودرو را انتخاب کنید';
    elseif (!isset($structure[$category]['subtypes'][$subtype])) $errors[] = 'نوع خودرو را انتخاب کنید';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE users SET city=?, address=?, national_id=?, smart_card=?, license_plate=?, vehicle_category=?, vehicle_subtype=? WHERE id=?");
        $stmt->execute(array($city, $address, $national_id, $smart_card, $license_plate, $category, $subtype, $user['id']));
        
        flash('success', 'پروفایل شما با موفقیت تکمیل شد.');
        
        // بازگشت به صفحه‌ای که کاربر قصد دیدنش را داشت
        if (isset($_SESSION['redirect_after_profile'])) {
            $url = $_SESSION['redirect_after_profile'];
            unset($_SESSION['redirect_after_profile']);
            redirect($url);
        } else {
            redirect('/../dashboard.php');
        }
    }
}

$pageTitle = 'تکمیل پروفایل راننده';
include __DIR__ . '/header.php';
?>

<div class="container py-3">
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i> برای مشاهده جزئیات بار و ارسال پیشنهاد، ابتدا باید اطلاعات پروفایل خود را تکمیل کنید.
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person"></i> اطلاعات شخصی</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">شماره موبایل</label>
                        <input type="text" class="form-control" value="<?= e($driverData['phone']) ?>" disabled readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">کد ملی *</label>
                        <input type="text" name="national_id" class="form-control" pattern="\d{10}" maxlength="10" value="<?= e(isset($_POST['national_id']) ? $_POST['national_id'] : $driverData['national_id']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">شهر *</label>
                        <input type="text" name="city" class="form-control" value="<?= e(isset($_POST['city']) ? $_POST['city'] : $driverData['city']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">آدرس *</label>
                        <input type="text" name="address" class="form-control" value="<?= e(isset($_POST['address']) ? $_POST['address'] : $driverData['address']) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-truck"></i> اطلاعات خودرو</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label">شماره پلاک خودرو *</label>
                        <input type="text" name="license_plate" class="form-control" value="<?= e(isset($_POST['license_plate']) ? $_POST['license_plate'] : $driverData['license_plate']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">شماره هوشمند/گواهینامه *</label>
                        <input type="text" name="smart_card" class="form-control" value="<?= e(isset($_POST['smart_card']) ? $_POST['smart_card'] : $driverData['smart_card']) ?>" required>
                    </div>
                    
                    <div class="col-12 mt-4">
                        <label class="form-label fw-bold">دسته خودرو *</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($structure as $k => $c): ?>
                                <label class="border rounded p-2" style="cursor:pointer">
                                    <input type="radio" name="category" value="<?= $k ?>" class="category-radio" required 
                                        <?= (isset($_POST['category']) ? $_POST['category'] : $driverData['vehicle_category']) === $k ? 'checked' : '' ?>>
                                    <i class="bi <?= $c['icon'] ?>" style="color:<?= $c['color'] ?>"></i>
                                    <?= $c['label'] ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12" id="subtypeSection" style="display:none;">
                        <label class="form-label fw-bold">نوع خودرو *</label>
                        <div id="subtypeContainer" class="d-flex flex-wrap gap-2"></div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-success w-100 btn-lg">ذخیره و بازگشت</button>
    </form>
</div>

<script>
var vehicleData = <?= json_encode($structure, JSON_UNESCAPED_UNICODE) ?>;
var preSub = <?= json_encode(isset($_POST['subtype']) ? $_POST['subtype'] : $driverData['vehicle_subtype']) ?>;
var preCat = <?= json_encode(isset($_POST['category']) ? $_POST['category'] : $driverData['vehicle_category']) ?>;

function renderSubtypes(catKey) {
    var sec = document.getElementById('subtypeSection');
    var cont = document.getElementById('subtypeContainer');
    if (!catKey || !vehicleData[catKey]) { sec.style.display='none'; return; }
    cont.innerHTML = '';
    Object.keys(vehicleData[catKey].subtypes).forEach(function(k) {
        var l = document.createElement('label');
        l.className = 'border rounded p-2';
        l.style.cursor = 'pointer';
        l.innerHTML = '<input type="radio" name="subtype" value="'+k+'" required '+(preSub===k?'checked':'')+'> ' + vehicleData[catKey].subtypes[k];
        cont.appendChild(l);
    });
    sec.style.display = 'block';
}

document.querySelectorAll('.category-radio').forEach(function(r) {
    r.addEventListener('change', function() {
        if (this.checked) { preSub = ''; renderSubtypes(this.value); }
    });
});
if (preCat) renderSubtypes(preCat);
</script>

<?php include __DIR__ . '/footer.php'; ?>