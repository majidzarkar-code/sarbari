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
    
    // دریافت مختصات جغرافیایی
    $originLat = isset($_POST['origin_lat']) && $_POST['origin_lat'] !== '' ? (float)$_POST['origin_lat'] : null;
    $originLng = isset($_POST['origin_lng']) && $_POST['origin_lng'] !== '' ? (float)$_POST['origin_lng'] : null;
    $destLat = isset($_POST['destination_lat']) && $_POST['destination_lat'] !== '' ? (float)$_POST['destination_lat'] : null;
    $destLng = isset($_POST['destination_lng']) && $_POST['destination_lng'] !== '' ? (float)$_POST['destination_lng'] : null;
    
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
            origin_lat=?, origin_lng=?, destination_lat=?, destination_lng=?,
            freight_charge=?, insurance_amount=?, loading_date=?, description=?,
            sender_name=?, sender_phone=?, receiver_name=?, receiver_phone=?,
            vehicle_preferences=?, vehicle_categories=?, is_negotiable=?
            WHERE id=?");
        $stmt->execute(array(
            $cargoType, $weight, $vehicleType, $originCity, $destinationCity,
            $originAddress ?: null, $destAddress ?: null, $originPostal ?: null, $destPostal ?: null,
            $originLat, $originLng, $destLat, $destLng,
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

<!-- افزودن استایل تقویم شمسی -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">

<h5 class="mb-3"><i class="bi bi-pencil text-warning"></i> ویرایش بار #<?= $id ?></h5>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" id="cargoForm">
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
    
    <!-- بخش مبدا و مقصد با نقشه -->
    <div class="card">
        <div class="card-header"><i class="bi bi-geo-alt"></i> مسیر و آدرس</div>
        <div class="card-body">
            <div class="row g-4">
                <!-- مبدا -->
                <div class="col-md-6 border-end-md">
                    <h6 class="text-danger mb-3"><i class="bi bi-geo-alt-fill"></i> مبدا</h6>
                    <div class="mb-2">
                        <label class="form-label">شهر *</label>
                        <input type="text" name="origin_city" class="form-control" value="<?= e($cargo['origin_city']) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">کدپستی</label>
                        <input type="text" name="origin_postal_code" class="form-control" value="<?= e($cargo['origin_postal_code']) ?>" maxlength="10">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">آدرس دقیق</label>
                        <textarea name="origin_address" class="form-control" rows="2"><?= e($cargo['origin_address']) ?></textarea>
                    </div>
                    <button type="button" class="btn btn-danger w-100 mb-2" onclick="openMap('origin')">
                        <i class="bi bi-map"></i> انتخاب مبدا روی نقشه
                    </button>
                    <div class="row g-1">
                        <div class="col-6"><input type="text" name="origin_lat" id="origin_lat" class="form-control form-control-sm" readonly placeholder="عرض" value="<?= e($cargo['origin_lat']) ?>"></div>
                        <div class="col-6"><input type="text" name="origin_lng" id="origin_lng" class="form-control form-control-sm" readonly placeholder="طول" value="<?= e($cargo['origin_lng']) ?>"></div>
                    </div>
                    <div id="originPreview" class="small text-muted mt-1"></div>
                </div>

                <!-- مقصد -->
                <div class="col-md-6">
                    <h6 class="text-success mb-3"><i class="bi bi-geo-alt-fill"></i> مقصد</h6>
                    <div class="mb-2">
                        <label class="form-label">شهر *</label>
                        <input type="text" name="destination_city" class="form-control" value="<?= e($cargo['destination_city']) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">کدپستی</label>
                        <input type="text" name="destination_postal_code" class="form-control" value="<?= e($cargo['destination_postal_code']) ?>" maxlength="10">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">آدرس دقیق</label>
                        <textarea name="destination_address" class="form-control" rows="2"><?= e($cargo['destination_address']) ?></textarea>
                    </div>
                    <button type="button" class="btn btn-success w-100 mb-2" onclick="openMap('destination')">
                        <i class="bi bi-map"></i> انتخاب مقصد روی نقشه
                    </button>
                    <div class="row g-1">
                        <div class="col-6"><input type="text" name="destination_lat" id="destination_lat" class="form-control form-control-sm" readonly placeholder="عرض" value="<?= e($cargo['destination_lat']) ?>"></div>
                        <div class="col-6"><input type="text" name="destination_lng" id="destination_lng" class="form-control form-control-sm" readonly placeholder="طول" value="<?= e($cargo['destination_lng']) ?>"></div>
                    </div>
                    <div id="destinationPreview" class="small text-muted mt-1"></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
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
        <button type="submit" class="btn btn-warning btn-lg"><i class="bi bi-check-circle"></i> ذخیره تغییرات</button>
        <a href="./cargo-details.php?id=<?= $id ?>" class="btn btn-outline-secondary">انصراف</a>
    </div>
</form>

<!-- Modal نقشه -->
<div class="modal fade" id="mapModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-map"></i> انتخاب موقعیت</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">آدرس را جستجو کنید یا مختصات را وارد کنید.</p>
                <div class="input-group mb-2">
                    <input type="text" id="mapSearch" class="form-control" placeholder="جستجوی آدرس...">
                    <button type="button" class="btn btn-primary" onclick="searchAddress()">
                        <i class="bi bi-search"></i> جستجو
                    </button>
                </div>
                <div id="googleMap" style="height: 400px; border-radius: 12px; background: #f0f0f0;"></div>
                <div class="mt-3">
                    <label class="form-label small">یا لینک گوگل مپ را پیست کنید:</label>
                    <div class="input-group">
                        <input type="text" id="mapLink" class="form-control" placeholder="https://maps.google.com/?q=35.6892,51.3890">
                        <button type="button" class="btn btn-primary" onclick="parseMapLink()">استخراج</button>
                    </div>
                </div>
                <div class="mt-2 small">
                    <strong>انتخاب شده:</strong> <span id="selectedCoords">—</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" onclick="confirmLocation()">تایید موقعیت</button>
            </div>
        </div>
    </div>
</div>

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

// ============ نقشه گوگل ============
var currentTarget = 'origin';
var selectedLat = null, selectedLng = null;
var mapModal, mapInstance = null;

function openMap(target) {
    currentTarget = target;
    var latInp = document.getElementById(target + '_lat');
    var lngInp = document.getElementById(target + '_lng');
    
    selectedLat = latInp.value ? parseFloat(latInp.value) : 35.6892;
    selectedLng = lngInp.value ? parseFloat(lngInp.value) : 51.3890;
    
    updateMapPreview();
    
    if (!mapModal) mapModal = new bootstrap.Modal(document.getElementById('mapModal'));
    mapModal.show();
}

function updateMapPreview() {
    var mapBox = document.getElementById('googleMap');
    var url = 'https://maps.google.com/maps?q=' + selectedLat + ',' + selectedLng + '&z=14&output=embed&hl=fa';
    mapBox.innerHTML = '<iframe width="100%" height="100%" style="border:0;border-radius:12px" loading="lazy" src="' + url + '"></iframe>';
    document.getElementById('selectedCoords').textContent = selectedLat + ', ' + selectedLng;
}

function searchAddress() {
    var q = document.getElementById('mapSearch').value.trim();
    if (!q) return;
    
    fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(q) + '&limit=1&accept-language=fa')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.length > 0) {
                selectedLat = parseFloat(data[0].lat);
                selectedLng = parseFloat(data[0].lon);
                updateMapPreview();
            } else {
                alert('آدرس یافت نشد');
            }
        })
        .catch(function() { alert('خطا در جستجو'); });
}

function parseMapLink() {
    var link = document.getElementById('mapLink').value;
    var match = link.match(/[?&]q=(-?\d+\.?\d*),(-?\d+\.?\d*)/) 
             || link.match(/@(-?\d+\.?\d*),(-?\d+\.?\d*)/)
             || link.match(/(-?\d+\.\d+),\s*(-?\d+\.\d+)/);
    if (match) {
        selectedLat = parseFloat(match[1]);
        selectedLng = parseFloat(match[2]);
        updateMapPreview();
    } else {
        alert('لینک نامعتبر');
    }
}

function confirmLocation() {
    document.getElementById(currentTarget + '_lat').value = selectedLat;
    document.getElementById(currentTarget + '_lng').value = selectedLng;
    
    let previewId = currentTarget + 'Preview';
    document.getElementById(previewId).innerHTML = '<span class="text-primary"><i class="bi bi-hourglass-split"></i> در حال دریافت آدرس...</span>';

    // استفاده از فایل واسط PHP برای جلوگیری از بلاک شدن
    let url = `./geocode-proxy.php?lat=${selectedLat}&lng=${selectedLng}`;

    fetch(url)
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            let cityInput = document.querySelector(`input[name="${currentTarget}_city"]`);
            let addressInput = document.querySelector(`textarea[name="${currentTarget}_address"]`);
            
            if (cityInput && data.city) cityInput.value = data.city;
            if (addressInput && data.address) addressInput.value = data.address;
            
            document.getElementById(previewId).innerHTML = 
                `<span class="text-success"><i class="bi bi-check-circle"></i> ثبت شد: ${selectedLat}, ${selectedLng}<br><strong>آدرس:</strong> ${data.address}</span>`;
        } else {
            document.getElementById(previewId).innerHTML = 
                `<span class="text-warning"><i class="bi bi-exclamation-triangle"></i> ${data.message}</span>`;
        }
    })
    .catch(error => {
        document.getElementById(previewId).innerHTML = 
            `<span class="text-danger"><i class="bi bi-x-circle"></i> خطا در دریافت آدرس.</span>`;
    });
    
    mapModal.hide();
}

// تنظیم اولیه پیش‌نمایش
['origin','destination'].forEach(function(t) {
    var lat = document.getElementById(t + '_lat').value;
    var lng = document.getElementById(t + '_lng').value;
    if (lat && lng) {
        document.getElementById(t + 'Preview').innerHTML = 
            '<span class="text-success"><i class="bi bi-check-circle"></i> ثبت شده: ' + lat + ', ' + lng + '</span>';
    }
});
</script>

<!-- افزودن اسکریپت‌های تقویم شمسی -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>
<script>
$(document).ready(function() {
    $('.jalali-date').persianDatepicker({
        format: 'YYYY/MM/DD',
        initialValue: false,
        autoClose: true,
        observer: true,
        calendar: {
            persian: {
                locale: 'fa'
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../incloads/footer.php'; ?>