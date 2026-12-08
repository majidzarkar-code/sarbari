<?php
require_once __DIR__ . '/../init.php';
requireRole(array('Admin', 'CargoOwner', 'FreightCompany'));
// --- الزام تکمیل پروفایل برای باربری و صاحب بار ---
$currentUser = currentUser();
if (in_array($currentUser['role'], array('CargoOwner', 'FreightCompany'))) {
    if (!isBusinessProfileComplete($pdo, $currentUser['id'])) {
        flash('error', 'لطفاً برای ثبت بار، ابتدا پروفایل تجاری خود را تکمیل کنید.');
        $_SESSION['redirect_after_profile'] = './cargo-create.php';
        redirect('/../incloads/business-profile.php');
    }
}
$old = array(
    'cargoType'=>'','weight'=>'','originCity'=>'','destinationCity'=>'','originAddress'=>'',
    'destAddress'=>'','originPostal'=>'','destPostal'=>'','originLat'=>'','originLng'=>'',
    'destLat'=>'','destLng'=>'','loadingJalali'=>'','freight'=>'','insurance'=>'',
    'negotiable'=>0,'description'=>'','senderName'=>'','senderPhone'=>'','receiverName'=>'',
    'receiverPhone'=>'','category'=>'','subtype'=>'',
);
$errors = array();

// بارگذاری اطلاعات در صورت درخواست ثبت دوباره
if (isset($_GET['repost']) && !isset($_POST['cargo_type'])) {
    $repost_id = (int)$_GET['repost'];
    $stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ? AND owner_id = ?");
    $stmt->execute(array($repost_id, currentUser()['id']));
    $repost = $stmt->fetch();
    
    if ($repost) {
        $old = array(
            'cargoType' => $repost['cargo_type'],
            'weight' => $repost['weight'],
            'originCity' => $repost['origin_city'],
            'destinationCity' => $repost['destination_city'],
            'originAddress' => $repost['origin_address'],
            'destAddress' => $repost['destination_address'],
            'originPostal' => $repost['origin_postal_code'],
            'destPostal' => $repost['destination_postal_code'],
            'originLat' => $repost['origin_lat'],
            'originLng' => $repost['origin_lng'],
            'destLat' => $repost['destination_lat'],
            'destLng' => $repost['destination_lng'],
            'freight' => $repost['freight_charge'],
            'insurance' => $repost['insurance_amount'],
            'negotiable' => $repost['is_negotiable'],
            'description' => $repost['description'],
            'senderName' => $repost['sender_name'],
            'senderPhone' => $repost['sender_phone'],
            'receiverName' => $repost['receiver_name'],
            'receiverPhone' => $repost['receiver_phone'],
            'category' => $repost['vehicle_categories'],
            'subtype' => $repost['vehicle_preferences'],
            'loadingJalali' => '' // تاریخ بارگیری جدید خالی می‌شود
        );
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cargoType = trim(isset($_POST['cargo_type']) ? $_POST['cargo_type'] : '');
    $weight = (float)(isset($_POST['weight']) ? $_POST['weight'] : 0);
    $originCity = trim(isset($_POST['origin_city']) ? $_POST['origin_city'] : '');
    $destinationCity = trim(isset($_POST['destination_city']) ? $_POST['destination_city'] : '');
    $originAddress = trim(isset($_POST['origin_address']) ? $_POST['origin_address'] : '');
    $destAddress = trim(isset($_POST['destination_address']) ? $_POST['destination_address'] : '');
    $originPostal = trim(isset($_POST['origin_postal_code']) ? $_POST['origin_postal_code'] : '');
    $destPostal = trim(isset($_POST['destination_postal_code']) ? $_POST['destination_postal_code'] : '');
    $originLat = isset($_POST['origin_lat']) && $_POST['origin_lat'] !== '' ? (float)$_POST['origin_lat'] : null;
    $originLng = isset($_POST['origin_lng']) && $_POST['origin_lng'] !== '' ? (float)$_POST['origin_lng'] : null;
    $destLat = isset($_POST['destination_lat']) && $_POST['destination_lat'] !== '' ? (float)$_POST['destination_lat'] : null;
    $destLng = isset($_POST['destination_lng']) && $_POST['destination_lng'] !== '' ? (float)$_POST['destination_lng'] : null;
    $loadingJalali = trim(isset($_POST['loading_date_jalali']) ? $_POST['loading_date_jalali'] : '');
    $loadingDate = jalaliToDate($loadingJalali);
    $freight = (float)(isset($_POST['freight_charge']) ? $_POST['freight_charge'] : 0);
    $insurance = (float)(isset($_POST['insurance_amount']) ? $_POST['insurance_amount'] : 0);
    $negotiable = isset($_POST['is_negotiable']) ? 1 : 0;
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $senderName = trim(isset($_POST['sender_name']) ? $_POST['sender_name'] : '');
    $senderPhone = normalizePhone(trim(isset($_POST['sender_phone']) ? $_POST['sender_phone'] : ''));
    $receiverName = trim(isset($_POST['receiver_name']) ? $_POST['receiver_name'] : '');
    $receiverPhone = normalizePhone(trim(isset($_POST['receiver_phone']) ? $_POST['receiver_phone'] : ''));
    $category = isset($_POST['category']) ? $_POST['category'] : '';
    $subtype = isset($_POST['subtype']) ? $_POST['subtype'] : '';
    
    $old = compact('cargoType','weight','originCity','destinationCity','originAddress',
        'destAddress','originPostal','destPostal','originLat','originLng','destLat','destLng',
        'freight','insurance','negotiable','description','senderName',
        'senderPhone','receiverName','receiverPhone','category','subtype');
    $old['loadingJalali'] = $loadingJalali;
    
    // ===== اعتبارسنجی کامل =====
    if (empty($cargoType)) $errors[] = 'نوع بار الزامی است';
    elseif (mb_strlen($cargoType) < 3) $errors[] = 'نوع بار باید حداقل ۳ کاراکتر باشد';
    
    if ($weight <= 0) $errors[] = 'وزن نامعتبر است';
    elseif ($weight > 100) $errors[] = 'وزن نمی‌تواند بیشتر از ۱۰۰ تن باشد';
    
    if (empty($originCity)) $errors[] = 'شهر مبدا الزامی است';
    if (empty($destinationCity)) $errors[] = 'شهر مقصد الزامی است';
    
    // کدپستی ۱۰ رقم
    if ($originPostal && !preg_match('/^\d{10}$/', $originPostal)) 
        $errors[] = 'کدپستی مبدا باید ۱۰ رقم باشد';
    if ($destPostal && !preg_match('/^\d{10}$/', $destPostal)) 
        $errors[] = 'کدپستی مقصد باید ۱۰ رقم باشد';
    
    // تلفن‌ها
    if ($senderPhone && !validateIranPhone($senderPhone)) 
        $errors[] = 'شماره تلفن فرستنده نامعتبر است';
    if ($receiverPhone && !validateIranPhone($receiverPhone)) 
        $errors[] = 'شماره تلفن گیرنده نامعتبر است';
    
    if (!$negotiable && $freight <= 0) 
        $errors[] = 'کرایه را وارد کنید یا توافقی را تیک بزنید';
    
    if ($loadingJalali && !$loadingDate) $errors[] = 'تاریخ بارگیری نامعتبر است';
    if ($loadingDate && $loadingDate < date('Y-m-d')) $errors[] = 'تاریخ گذشته مجاز نیست';
    
    $structure = getVehicleStructure();
    if (!isset($structure[$category])) $errors[] = 'دسته خودرو را انتخاب کنید';
    elseif (!isset($structure[$category]['subtypes'][$subtype])) $errors[] = 'نوع خودرو را انتخاب کنید';
    
    if (empty($errors)) {
        $vehicleTypeMap = array(
            'Sedan'=>'LightTruck','Pickup'=>'LightTruck',
            'LightTruck'=>'MediumTruck','Truck'=>'HeavyTruck','Trailer'=>'Trailer',
        );
        $vehicleType = isset($vehicleTypeMap[$category]) ? $vehicleTypeMap[$category] : 'MediumTruck';
        $ownerId = currentUser()['id'];
        
        $stmt = $pdo->prepare("INSERT INTO cargos 
            (cargo_type, weight, vehicle_type, origin_city, destination_city,
             origin_address, destination_address, origin_postal_code, destination_postal_code,
             origin_lat, origin_lng, destination_lat, destination_lng,
             freight_charge, insurance_amount, loading_date, description, owner_id, status,
             receiver_name, receiver_phone, sender_name, sender_phone,
             vehicle_preferences, vehicle_categories, is_negotiable)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Active',?,?,?,?,?,?,?)");
        $stmt->execute(array(
            $cargoType, $weight, $vehicleType, $originCity, $destinationCity,
            $originAddress ?: null, $destAddress ?: null, $originPostal ?: null, $destPostal ?: null,
            $originLat, $originLng, $destLat, $destLng,
            $freight, $insurance ?: null, $loadingDate, $description ?: null, $ownerId,
            $receiverName ?: null, $receiverPhone ?: null,
            $senderName ?: null, $senderPhone ?: null,
            $subtype, $category, $negotiable
        ));
        
        $id = $pdo->lastInsertId();
        flash('success', 'بار با موفقیت ثبت شد');
        redirect('./cargo-waybill.php?id=' . $id);
    }
}

$structure = getVehicleStructure();
$pageTitle = 'ثبت بار';
include __DIR__ . '/../incloads/header.php';
?>

<!-- افزودن استایل تقویم شمسی -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">

<h5 class="mb-3"><i class="bi bi-plus-circle text-success"></i> ثبت بار جدید</h5>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" id="cargoForm">
    <!-- اطلاعات بار -->
    <div class="card">
        <div class="card-header"><i class="bi bi-box-seam"></i> اطلاعات بار</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">نوع بار *</label>
                    <input type="text" name="cargo_type" class="form-control" 
                           value="<?= e($old['cargoType']) ?>" required minlength="3" maxlength="50">
                </div>
                <div class="col-12">
                    <label class="form-label">وزن (تن) *</label>
                    <input type="number" step="0.1" min="0.1" max="100" name="weight" 
                           class="form-control" value="<?= e($old['weight']) ?>" required>
                </div>
            </div>
        </div>
    </div>
    
    <!-- انتخاب خودرو -->
    <div class="card">
        <div class="card-header"><i class="bi bi-truck"></i> خودرو *</div>
        <div class="card-body">
            <label class="form-label fw-bold">دسته:</label>
            <div class="category-radios">
                <?php foreach ($structure as $k => $c): ?>
                    <label class="category-radio-card">
                        <input type="radio" name="category" value="<?= $k ?>" class="category-radio" 
                               required <?= $old['category']===$k?'checked':'' ?>>
                        <div class="category-content" style="border-color:<?= $c['color'] ?>">
                            <i class="bi <?= $c['icon'] ?>" style="color:<?= $c['color'] ?>"></i>
                            <strong><?= $c['label'] ?></strong>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
            <div id="subtypeSection" style="display:none;margin-top:20px">
                <label class="form-label fw-bold">نوع:</label>
                <div id="subtypeContainer" class="subtype-radios"></div>
            </div>
        </div>
    </div>
    
    <!-- مبدا با نقشه -->
    <div class="card">
        <div class="card-header bg-danger text-white"><i class="bi bi-geo-alt-fill"></i> مبدا</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6">
                    <label class="form-label">شهر *</label>
                    <input type="text" name="origin_city" class="form-control" 
                           value="<?= e($old['originCity']) ?>" required>
                </div>
                <div class="col-6">
                    <label class="form-label">کدپستی (۱۰ رقم)</label>
                    <input type="text" name="origin_postal_code" class="form-control" 
                           maxlength="10" pattern="\d{10}" inputmode="numeric"
                           value="<?= e($old['originPostal']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">آدرس دقیق</label>
                    <textarea name="origin_address" class="form-control" rows="2"><?= e($old['originAddress']) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-danger w-100" 
                            onclick="openMap('origin')">
                        <i class="bi bi-map"></i> انتخاب مبدا روی نقشه گوگل
                    </button>
                </div>
                <div class="col-6">
                    <label class="form-label small">عرض جغرافیایی</label>
                    <input type="text" name="origin_lat" id="origin_lat" class="form-control form-control-sm" 
                           readonly value="<?= e($old['originLat']) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small">طول جغرافیایی</label>
                    <input type="text" name="origin_lng" id="origin_lng" class="form-control form-control-sm" 
                           readonly value="<?= e($old['originLng']) ?>">
                </div>
                <div class="col-12">
                    <div id="originPreview" class="small text-muted"></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- مقصد با نقشه -->
    <div class="card">
        <div class="card-header bg-success text-white"><i class="bi bi-geo-alt-fill"></i> مقصد</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6">
                    <label class="form-label">شهر *</label>
                    <input type="text" name="destination_city" class="form-control" 
                           value="<?= e($old['destinationCity']) ?>" required>
                </div>
                <div class="col-6">
                    <label class="form-label">کدپستی (۱۰ رقم)</label>
                    <input type="text" name="destination_postal_code" class="form-control" 
                           maxlength="10" pattern="\d{10}" inputmode="numeric"
                           value="<?= e($old['destPostal']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">آدرس دقیق</label>
                    <textarea name="destination_address" class="form-control" rows="2"><?= e($old['destAddress']) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-success w-100" 
                            onclick="openMap('destination')">
                        <i class="bi bi-map"></i> انتخاب مقصد روی نقشه گوگل
                    </button>
                </div>
                <div class="col-6">
                    <label class="form-label small">عرض جغرافیایی</label>
                    <input type="text" name="destination_lat" id="destination_lat" 
                           class="form-control form-control-sm" readonly value="<?= e($old['destLat']) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small">طول جغرافیایی</label>
                    <input type="text" name="destination_lng" id="destination_lng" 
                           class="form-control form-control-sm" readonly value="<?= e($old['destLng']) ?>">
                </div>
                <div class="col-12">
                    <div id="destinationPreview" class="small text-muted"></div>
                </div>
                <div class="col-12">
                    <label class="form-label">تاریخ بارگیری (شمسی)</label>
                    <input type="text" name="loading_date_jalali" 
                           class="form-control jalali-date" 
                           placeholder="<?= todayJalali() ?>" 
                           value="<?= e($old['loadingJalali']) ?>">
                    <small class="text-muted">امروز: <?= todayJalali() ?> — فقط امروز و آینده</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- فرستنده و گیرنده با اعتبارسنجی تلفن -->
    <div class="card">
        <div class="card-header"><i class="bi bi-people"></i> فرستنده و گیرنده</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6">
                    <label class="form-label">نام فرستنده</label>
                    <input type="text" name="sender_name" class="form-control" 
                           value="<?= e($old['senderName']) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label">تلفن فرستنده</label>
                    <input type="tel" name="sender_phone" class="form-control phone-input" 
                           placeholder="09123456789" pattern="09[0-9]{9}" maxlength="11" 
                           inputmode="numeric" value="<?= e($old['senderPhone']) ?>">
                    <small class="text-muted">مثال: 09123456789</small>
                </div>
                <div class="col-6">
                    <label class="form-label">نام گیرنده</label>
                    <input type="text" name="receiver_name" class="form-control" 
                           value="<?= e($old['receiverName']) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label">تلفن گیرنده</label>
                    <input type="tel" name="receiver_phone" class="form-control phone-input" 
                           placeholder="09123456789" pattern="09[0-9]{9}" maxlength="11" 
                           inputmode="numeric" value="<?= e($old['receiverPhone']) ?>">
                </div>
            </div>
        </div>
    </div>
    
    <!-- مالی -->
    <div class="card">
        <div class="card-header"><i class="bi bi-cash-coin"></i> مالی</div>
        <div class="card-body">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="is_negotiable" 
                       id="negCheck" value="1" <?= $old['negotiable']?'checked':'' ?>>
                <label class="form-check-label fw-bold" for="negCheck">
                    <i class="bi bi-handshake"></i> کرایه توافقی
                </label>
            </div>
            <div class="row g-3">
                <div class="col-6" id="freightBox">
                    <label class="form-label">کرایه (تومان)</label>
                    <input type="number" name="freight_charge" class="form-control" 
                           value="<?= e($old['freight']) ?>" min="0" step="1000">
                </div>
                <div class="col-6">
                    <label class="form-label">بیمه (تومان)</label>
                    <input type="number" name="insurance_amount" class="form-control" 
                           value="<?= e($old['insurance']) ?>" min="0" step="1000">
                </div>
                <div class="col-12">
                    <label class="form-label">توضیحات</label>
                    <textarea name="description" class="form-control" rows="3" 
                              maxlength="500"><?= e($old['description']) ?></textarea>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-grid gap-2 mb-3">
        <button type="submit" class="btn btn-success btn-lg">
            <i class="bi bi-check-circle"></i> ثبت و صدور بارنامه
        </button>
        <a href="dashboard.php" class="btn btn-outline-secondary">انصراف</a>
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
                <p class="small text-muted">روی نقشه کلیک کنید یا آدرس را جستجو کنید</p>
                <div class="input-group mb-2">
                    <input type="text" id="mapSearch" class="form-control" placeholder="جستجوی آدرس...">
                    <button type="button" class="btn btn-primary" onclick="searchAddress()">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
                <div id="googleMap" style="height: 400px; border-radius: 12px; background: #f0f0f0;"></div>
                <div class="mt-3">
                    <label class="form-label small">یا لینک گوگل مپ را پیست کنید:</label>
                    <div class="input-group">
                        <input type="text" id="mapLink" class="form-control" 
                               placeholder="https://maps.google.com/?q=35.6892,51.3890">
                        <button type="button" class="btn btn-primary" onclick="parseMapLink()">استخراج</button>
                    </div>
                </div>
                <div class="mt-2 small">
                    <strong>انتخاب شده:</strong>
                    <span id="selectedCoords">—</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" onclick="confirmLocation()">تایید</button>
            </div>
        </div>
    </div>
</div>

<script>
var vehicleData = <?= json_encode($structure, JSON_UNESCAPED_UNICODE) ?>;
var preSub = <?= json_encode($old['subtype']) ?>;
var preCat = <?= json_encode($old['category']) ?>;

function renderSubtypes(catKey) {
    var sec = document.getElementById('subtypeSection');
    var cont = document.getElementById('subtypeContainer');
    if (!catKey || !vehicleData[catKey]) { sec.style.display='none'; return; }
    cont.innerHTML = '';
    Object.keys(vehicleData[catKey].subtypes).forEach(function(k) {
        var l = document.createElement('label');
        l.className = 'subtype-radio-card';
        l.innerHTML = '<input type="radio" name="subtype" value="'+k+'" required '+(preSub===k?'checked':'')+'><div class="subtype-content">'+vehicleData[catKey].subtypes[k]+'</div>';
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

var negCheck = document.getElementById('negCheck');
var freightBox = document.getElementById('freightBox');
function toggleNeg() {
    freightBox.style.opacity = negCheck.checked ? '0.5' : '1';
}
negCheck.addEventListener('change', toggleNeg);
toggleNeg();

// فقط اعداد در تلفن‌ها
document.querySelectorAll('.phone-input').forEach(function(inp) {
    inp.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
    });
});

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
    var url = 'https://maps.google.com/maps?q=' + selectedLat + ',' + selectedLng + 
              '&z=14&output=embed&hl=fa';
    mapBox.innerHTML = '<iframe width="100%" height="100%" style="border:0;border-radius:12px" ' +
                       'loading="lazy" src="' + url + '"></iframe>';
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
    
    // Reverse geocoding برای پر کردن خودکار شهر و آدرس
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${selectedLat}&lon=${selectedLng}&accept-language=fa`)
        .then(response => response.json())
        .then(data => {
            if (data && data.address) {
                // استخراج شهر
                let city = data.address.city || data.address.town || data.address.village || data.address.county || '';
                // استخراج آدرس (می‌توانید جزئیات بیشتری اضافه کنید)
                let address = data.display_name || '';
                
                // پر کردن فیلدهای مربوطه
                let cityInput = document.querySelector(`input[name="${currentTarget}_city"]`);
                let addressInput = document.querySelector(`textarea[name="${currentTarget}_address"]`);
                if (cityInput && city) cityInput.value = city;
                if (addressInput && address) addressInput.value = address;
                
                // بروزرسانی پیش‌نمایش
                document.getElementById(currentTarget + 'Preview').innerHTML = 
                    `<span class="text-success"><i class="bi bi-check-circle"></i> مختصات ثبت شد: ${selectedLat}, ${selectedLng}<br><strong>آدرس:</strong> ${address}</span>`;
            } else {
                document.getElementById(currentTarget + 'Preview').innerHTML = 
                    `<span class="text-success"><i class="bi bi-check-circle"></i> مختصات ثبت شد: ${selectedLat}, ${selectedLng}</span>`;
            }
        })
        .catch(error => {
            console.error('Reverse geocoding error:', error);
            document.getElementById(currentTarget + 'Preview').innerHTML = 
                `<span class="text-success"><i class="bi bi-check-circle"></i> مختصات ثبت شد: ${selectedLat}, ${selectedLng}</span>`;
        });
    
    mapModal.hide();
}

// تنظیم اولیه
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