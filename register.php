<?php
require_once __DIR__ . '/../init.php';
if (isLoggedIn()) redirect('/dashboard.php');

$old = array('phone'=>'','fullName'=>'','email'=>'','role'=>'','companyName'=>'','plate'=>'');
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = normalizePhone(isset($_POST['phone']) ? $_POST['phone'] : '');
    $fullName = trim(isset($_POST['full_name']) ? $_POST['full_name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $role = isset($_POST['role']) ? $_POST['role'] : '';
    $company = trim(isset($_POST['company_name']) ? $_POST['company_name'] : '');
    $plate = trim(isset($_POST['license_plate']) ? $_POST['license_plate'] : '');
    
    $old = array('phone'=>$phone,'fullName'=>$fullName,'email'=>$email,'role'=>$role,
                 'companyName'=>$company,'plate'=>$plate);
    
    if (!validateIranPhone($phone)) $errors[] = 'شماره موبایل نامعتبر';
    if (empty($fullName)) $errors[] = 'نام کامل الزامی';
    if (!in_array($role, array('Driver','FreightCompany','CargoOwner'))) $errors[] = 'نقش نامعتبر';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل نامعتبر';
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute(array($phone));
        if ($stmt->fetch()) $errors[] = 'این شماره قبلاً ثبت شده. <a href="login.php">ورود</a>';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, phone, email, full_name, role, company_name, license_plate, password) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute(array(
                'u' . $phone, $phone, $email ?: null, $fullName, $role,
                $company ?: null, $plate ?: null,
                password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)
            ));
            
            $newId = $pdo->lastInsertId();
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute(array($newId));
            $user = $stmt->fetch();
            
            loginUser($user);
            flash('success', 'ثبت‌نام موفق. خوش آمدید!');
            redirect('/dashboard.php');
        } catch (PDOException $ex) {
            $errors[] = 'خطا در ثبت‌نام';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ثبت‌نام</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo"><i class="bi bi-person-plus"></i></div>
        <h4 class="auth-title">ثبت‌نام</h4>
        
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= $er ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <div class="mb-3">
                <label class="form-label">شماره موبایل *</label>
                <input type="tel" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">نام کامل *</label>
                <input type="text" name="full_name" class="form-control" value="<?= e($old['fullName']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">ایمیل (اختیاری)</label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">نقش *</label>
                <div class="role-cards">
                    <?php foreach (array('CargoOwner'=>'صاحب بار','Driver'=>'راننده','FreightCompany'=>'شرکت باربری') as $k => $v): ?>
                        <label class="role-card">
                            <input type="radio" name="role" value="<?= $k ?>" required <?= $old['role'] === $k ? 'checked' : '' ?>>
                            <div class="role-content"><span><?= $v ?></span></div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mb-3 d-none" id="companyBox">
                <label class="form-label">نام شرکت</label>
                <input type="text" name="company_name" class="form-control" value="<?= e($old['companyName']) ?>">
            </div>
            <div class="mb-3 d-none" id="plateBox">
                <label class="form-label">شماره پلاک</label>
                <input type="text" name="license_plate" class="form-control" value="<?= e($old['plate']) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">ثبت‌نام</button>
        </form>
        <div class="text-center"><a href="/incloads/login.php">قبلاً ثبت‌نام کرده‌ام</a></div>
    </div>
</div>

<script>
var radios = document.querySelectorAll('input[name="role"]');
function toggleFields() {
    var v = (document.querySelector('input[name="role"]:checked') || {}).value;
    document.getElementById('companyBox').classList.toggle('d-none', v !== 'FreightCompany');
    document.getElementById('plateBox').classList.toggle('d-none', v !== 'Driver');
}
radios.forEach(function(r) { r.addEventListener('change', toggleFields); });
toggleFields();
</script>
</body>
</html>