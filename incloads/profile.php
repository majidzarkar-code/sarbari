<?php
require_once __DIR__ . '/../init.php';
requireRole(array('FreightCompany', 'CargoOwner'));

$user = currentUser();
$errors = array();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute(array($user['id']));
$data = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name']);
    $company_city = trim($_POST['company_city']);
    $company_address = trim($_POST['company_address']);
    $company_postal = trim($_POST['company_postal_code']);
    $company_phone = normalizePhone(trim($_POST['company_phone']));
    $bank_card = trim($_POST['bank_card']);
    $bank_sheba = trim($_POST['bank_sheba']);
    $account_holder = trim($_POST['account_holder']);

    // اعتبارسنجی
    if (empty($company_name)) $errors[] = 'نام شرکت/شخص الزامی است';
    if (empty($company_city)) $errors[] = 'شهر الزامی است';
    if (empty($company_address)) $errors[] = 'آدرس الزامی است';
    if (!preg_match('/^\d{10}$/', $company_postal)) $errors[] = 'کدپستی باید ۱۰ رقم باشد';
    if (!validateIranPhone($company_phone)) $errors[] = 'شماره تلفن نامعتبر است';
    if (empty($bank_card) && empty($bank_sheba)) $errors[] = 'وارد کردن شماره کارت یا شبا الزامی است';
    if (empty($account_holder)) $errors[] = 'نام صاحب حساب الزامی است';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE users SET company_name=?, company_city=?, company_address=?, company_postal_code=?, company_phone=?, bank_card=?, bank_sheba=?, account_holder=? WHERE id=?");
        $stmt->execute(array($company_name, $company_city, $company_address, $company_postal, $company_phone, $bank_card, $bank_sheba, $account_holder, $user['id']));
        
        flash('success', 'پروفایل تجاری شما با موفقیت تکمیل شد.');
        
        if (isset($_SESSION['redirect_after_profile'])) {
            $url = $_SESSION['redirect_after_profile'];
            unset($_SESSION['redirect_after_profile']);
            redirect($url);
        } else {
            redirect('/../dashboard.php');
        }
    }
}

$pageTitle = 'تکمیل پروفایل تجاری';
include __DIR__ . '/header.php';
?>

<div class="container py-3">
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i> برای ثبت بار، ابتدا باید اطلاعات شرکت/شخص و اطلاعات بانکی خود را تکمیل کنید.
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-building"></i> اطلاعات شرکت / شخص</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">نام شرکت / نام و نام خانوادگی *</label>
                        <input type="text" name="company_name" class="form-control" value="<?= e(isset($_POST['company_name']) ? $_POST['company_name'] : $data['company_name']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">شهر *</label>
                        <input type="text" name="company_city" class="form-control" value="<?= e(isset($_POST['company_city']) ? $_POST['company_city'] : $data['company_city']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">کدپستی (۱۰ رقم) *</label>
                        <input type="text" name="company_postal_code" class="form-control" maxlength="10" value="<?= e(isset($_POST['company_postal_code']) ? $_POST['company_postal_code'] : $data['company_postal_code']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">آدرس دقیق *</label>
                        <textarea name="company_address" class="form-control" rows="2" required><?= e(isset($_POST['company_address']) ? $_POST['company_address'] : $data['company_address']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">تلفن ثابت شرکت *</label>
                        <input type="text" name="company_phone" class="form-control" placeholder="02112345678" value="<?= e(isset($_POST['company_phone']) ? $_POST['company_phone'] : $data['company_phone']) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-credit-card"></i> اطلاعات بانکی (جهت استرداد کرایه)</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">نام صاحب حساب *</label>
                        <input type="text" name="account_holder" class="form-control" value="<?= e(isset($_POST['account_holder']) ? $_POST['account_holder'] : $data['account_holder']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">شماره کارت (اختیاری)</label>
                        <input type="text" name="bank_card" class="form-control" dir="ltr" maxlength="16" placeholder="6037********1234" value="<?= e(isset($_POST['bank_card']) ? $_POST['bank_card'] : $data['bank_card']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">شماره شبا (اختیاری)</label>
                        <input type="text" name="bank_sheba" class="form-control" dir="ltr" maxlength="24" placeholder="IR************" value="<?= e(isset($_POST['bank_sheba']) ? $_POST['bank_sheba'] : $data['bank_sheba']) ?>">
                    </div>
                    <div class="col-12 mt-2">
                        <small class="text-muted">حداقل یکی از موارد شماره کارت یا شبا باید وارد شود.</small>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-success w-100 btn-lg">ذخیره اطلاعات و بازگشت</button>
    </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>