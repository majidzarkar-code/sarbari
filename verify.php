<?php
require_once __DIR__ . '/../init.php';
$phone = isset($_SESSION['login_phone']) ? $_SESSION['login_phone'] : '';
if (!$phone) redirect('/incloads/login.php');

$error = '';
$demo = isset($_SESSION['otp_demo']) ? $_SESSION['otp_demo'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend'])) {
        $otp = generateOTP();
        $pdo->prepare("DELETE FROM otp_codes WHERE phone = ?")->execute(array($phone));
        $pdo->prepare("INSERT INTO otp_codes (phone, code, expires_at) 
                      VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))")
            ->execute(array($phone, $otp));
        sendSMS($phone, "کد ورود: $otp");
        $_SESSION['otp_demo'] = $otp;
        flash('success', 'کد جدید ارسال شد');
        redirect('/incloads/verify.php');
    }
    
    $code = '';
    for ($i = 1; $i <= 6; $i++) {
        $code .= isset($_POST["c$i"]) ? $_POST["c$i"] : '';
    }
    
    if (strlen($code) !== 6) {
        $error = 'کد ۶ رقمی را کامل وارد کنید';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM otp_codes WHERE phone = ? AND code = ? AND expires_at > NOW()");
        $stmt->execute(array($phone, $code));
        if (!$stmt->fetch()) {
            $error = 'کد نامعتبر یا منقضی شده';
        } else {
            $pdo->prepare("DELETE FROM otp_codes WHERE phone = ?")->execute(array($phone));
            $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
            $stmt->execute(array($phone));
            $user = $stmt->fetch();
            if ($user) {
                loginUser($user);
                unset($_SESSION['login_phone'], $_SESSION['otp_demo']);
                flash('success', 'خوش آمدید ' . $user['full_name']);
                redirect('/dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأیید کد</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo"><i class="bi bi-shield-lock"></i></div>
        <h4 class="auth-title">کد تأیید</h4>
        <p class="auth-subtitle">کد ارسال شده به <b dir="ltr"><?= e($phone) ?></b></p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        
        <?php if ($demo): ?>
            <div class="alert alert-warning small">
                <i class="bi bi-info-circle"></i> حالت تست: کد <b><?= e($demo) ?></b>
            </div>
        <?php endif; ?>
        
        <form method="post" id="otpForm">
            <div class="otp-inputs">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <input type="tel" name="c<?= $i ?>" maxlength="1" inputmode="numeric" 
                           pattern="[0-9]" autocomplete="off" required>
                <?php endfor; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                <i class="bi bi-check-circle"></i> تأیید
            </button>
        </form>
        
        <form method="post" class="text-center mb-2">
            <button type="submit" name="resend" class="btn btn-link btn-sm">
                <i class="bi bi-arrow-clockwise"></i> ارسال مجدد
            </button>
        </form>
        
        <a href="incloads/login.php" class="btn btn-outline-secondary btn-sm w-100">تغییر شماره</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var inputs = document.querySelectorAll('.otp-inputs input');
    
    inputs.forEach(function(input, idx) {
        // تایپ عدد → برو بعدی
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            
            if (this.value.length === 1 && idx < inputs.length - 1) {
                inputs[idx + 1].focus();
            }
            
            // اگر آخرین خانه پر شد، خودکار ارسال کن (اختیاری)
            if (idx === inputs.length - 1 && this.value) {
                var allFilled = true;
                for (var i = 0; i < inputs.length; i++) {
                    if (!inputs[i].value) { allFilled = false; break; }
                }
                if (allFilled) {
                    // خودکار submit کن بعد از یک تاخیر کوتاه
                    setTimeout(function() {
                        document.getElementById('otpForm').submit();
                    }, 200);
                }
            }
        });
        
        // Backspace → قبلی
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) {
                inputs[idx - 1].focus();
                inputs[idx - 1].value = '';
                e.preventDefault();
            }
        });
        
        // Paste
        input.addEventListener('paste', function(e) {
            e.preventDefault();
            var pasted = (e.clipboardData || window.clipboardData).getData('text');
            pasted = pasted.replace(/\D/g, '');
            
            for (var i = 0; i < pasted.length && (idx + i) < inputs.length; i++) {
                inputs[idx + i].value = pasted[i];
            }
            
            var next = Math.min(idx + pasted.length, inputs.length - 1);
            inputs[next].focus();
            
            // اگر همه پر شد، ارسال
            var allFilled = true;
            for (var j = 0; j < inputs.length; j++) {
                if (!inputs[j].value) { allFilled = false; break; }
            }
            if (allFilled) {
                setTimeout(function() {
                    document.getElementById('otpForm').submit();
                }, 200);
            }
        });
        
        // Focus → انتخاب
        input.addEventListener('focus', function() {
            this.select();
        });
        
        // کلید عددی موبایل
        input.addEventListener('keypress', function(e) {
            if (e.key.length === 1 && !/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    });
    
    // فوکوس اولیه روی خانه اول
    if (inputs[0]) inputs[0].focus();
});
</script>

</body>
</html>