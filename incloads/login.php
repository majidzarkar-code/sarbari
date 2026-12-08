<?php
require_once __DIR__ . '/../init.php';

if (isLoggedIn()) redirect('/../dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = normalizePhone(isset($_POST['phone']) ? $_POST['phone'] : '');
    
    if (!validateIranPhone($phone)) {
        $error = 'شماره موبایل نامعتبر است';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute(array($phone));
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'این شماره ثبت نشده است. <a href="register.php" class="alert-link">ثبت‌نام کنید</a>';
        } else {
            $otp = generateOTP();
            $pdo->prepare("DELETE FROM otp_codes WHERE phone = ?")->execute(array($phone));
            $pdo->prepare("INSERT INTO otp_codes (phone, code, expires_at) 
                          VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))")
                ->execute(array($phone, $otp));
            
            sendSMS($phone, "کد ورود شما: $otp");
            $_SESSION['login_phone'] = $phone;
            $_SESSION['otp_demo'] = $otp;
            
            redirect('./verify.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/style.css" rel="stylesheet">
    <script>
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    window.deferredPrompt = e;
    console.log('✅ PWA قابل نصب است');
    
    // دکمه را فعال کن
    const btn = document.getElementById('downloadBtn');
    if (btn) btn.classList.add('pwa-ready');
});

window.addEventListener('appinstalled', () => {
    console.log('✅ PWA نصب شد');
    window.deferredPrompt = null;
});
</script>
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo"><i class="bi bi-truck"></i></div>
        <h4 class="auth-title">ورود به سامانه</h4>
        <p class="auth-subtitle">شماره موبایل خود را وارد کنید</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= $error ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="mb-3">
                <label class="form-label">شماره موبایل</label>
                <input type="tel" name="phone" class="form-control form-control-lg" 
                       placeholder="09123456789" value="<?= e($_POST['phone'] ?? '') ?>" 
                       inputmode="numeric" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                <i class="bi bi-send"></i> دریافت کد تأیید
            </button>
        </form>
        <!-- دکمه دانلود اپلیکیشن -->
<div class="app-download-section" id="appDownloadSection">
    <div class="app-download-card">
        <div class="app-icon">🚛</div>
        <div class="app-info">
            <h4>اپلیکیشن سامانه حمل و نقل بار</h4>
            <p>سریع‌تر، راحت‌تر، همیشه همراه شما</p>
        </div>
        <a href="#" class="btn-download" id="downloadBtn" onclick="handleAppDownload(event)">
            <span class="download-icon">⬇️</span>
            <span id="downloadBtnText">دانلود اپلیکیشن</span>
        </a>
    </div>
    <div class="store-buttons" id="storeButtons" style="display:none;">
        <a href="https://play.google.com/store/apps/details?id=com.yourcompany.cargos" 
           class="store-btn google-play" target="_blank" rel="noopener">
            <span>📱</span> Google Play
        </a>
        <a href="https://cafebazaar.ir/app/com.yourcompany.cargos" 
           class="store-btn bazaar" target="_blank" rel="noopener">
            <span>🏪</span> بازار
        </a>
    </div>
</div>

<style>
.app-download-section {
    margin-top: 20px;
    padding: 0 10px;
}
.app-download-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 16px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.3);
    color: #fff;
}
.app-icon {
    font-size: 36px;
    flex-shrink: 0;
}
.app-info {
    flex: 1;
    min-width: 180px;
}
.app-info h4 {
    margin: 0 0 4px;
    font-size: 15px;
    font-weight: 700;
}
.app-info p {
    margin: 0;
    font-size: 12px;
    opacity: 0.9;
}
.btn-download {
    background: #fff;
    color: #667eea;
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.2s, box-shadow 0.2s;
    white-space: nowrap;
}
.btn-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.2);
}
.store-buttons {
    display: flex;
    gap: 10px;
    margin-top: 12px;
    flex-wrap: wrap;
}
.store-btn {
    flex: 1;
    min-width: 140px;
    padding: 12px;
    border-radius: 12px;
    text-decoration: none;
    text-align: center;
    font-weight: 700;
    font-size: 14px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.2s;
}
.store-btn:hover { transform: translateY(-2px); }
.google-play { background: #000; }
.bazaar { background: #4caf50; }

/* حالت دسکتاپ */
@media (min-width: 769px) {
    .app-download-card {
        flex-direction: column;
        text-align: center;
    }
    .btn-download { width: 100%; justify-content: center; }
}
</style>
 <script>
function detectDevice() {
    const ua = navigator.userAgent || navigator.vendor || window.opera;
    
    // تشخیص iOS
    if (/iPad|iPhone|iPod/.test(ua) && !window.MSStream) {
        return 'ios';
    }
    // تشخیص اندروید
    if (/android/i.test(ua)) {
        return 'android';
    }
    // تشخیص دسکتاپ
    return 'desktop';
}

function handleAppDownload(e) {
    e.preventDefault();
    const device = detectDevice();
    const APK_URL = '/cargos/downloads/cargos-latest.apk';
    const PLAY_URL = 'https://play.google.com/store/apps/details?id=com.yourcompany.cargos';
    const BAZAAR_URL = 'https://cafebazaar.ir/app/com.yourcompany.cargos';
    const APP_STORE_URL = 'https://apps.apple.com/app/id1234567890';
    
    if (device === 'android') {
        // برای اندروید: اگر PWA قابل نصب است، اول نصب پیشنهاد شود
        if (window.deferredPrompt) {
            window.deferredPrompt.prompt();
            window.deferredPrompt.userChoice.then((choice) => {
                if (choice.outcome === 'accepted') {
                    console.log('✅ PWA نصب شد');
                } else {
                    window.location.href = PLAY_URL;
                }
            });
        } else {
            // لینک انتخاب منبع
            showStoreSelection(PLAY_URL, BAZAAR_URL, APK_URL);
        }
    } 
    else if (device === 'ios') {
        // iOS: نمایش راهنمای Add to Home Screen
        showIosInstallGuide(APP_STORE_URL);
    } 
    else {
        // دسکتاپ: نمایش QR code یا پیام
        showDesktopGuide();
    }
}

function showStoreSelection(playUrl, bazaarUrl, apkUrl) {
    const html = `
        <div style="text-align:center; padding:20px;">
            <h3 style="margin-bottom:20px;">منبع دانلود را انتخاب کنید:</h3>
            <a href="${playUrl}" target="_blank" style="display:block; background:#000; color:#fff; padding:14px; border-radius:12px; text-decoration:none; margin-bottom:10px; font-weight:bold;">📱 Google Play</a>
            <a href="${bazaarUrl}" target="_blank" style="display:block; background:#4caf50; color:#fff; padding:14px; border-radius:12px; text-decoration:none; margin-bottom:10px; font-weight:bold;">🏪 کافه بازار</a>
            <a href="${apkUrl}" download style="display:block; background:#ff9800; color:#fff; padding:14px; border-radius:12px; text-decoration:none; font-weight:bold;">⬇️ دانلود مستقیم APK</a>
        </div>
    `;
    showModal(html);
}

function showIosInstallGuide(appStoreUrl) {
    const html = `
        <div style="padding:20px; text-align:right; direction:rtl;">
            <h3 style="margin-top:0;">📱 نصب روی iPhone / iPad</h3>
            <ol style="line-height:2; padding-right:20px;">
                <li>این صفحه را در <b>Safari</b> باز کنید</li>
                <li>دکمه <b>اشتراک‌گذاری</b> (مربع با فلش بالا) را بزنید</li>
                <li>گزینه <b>Add to Home Screen</b> را انتخاب کنید</li>
                <li>روی <b>Add</b> بزنید — آیکون در صفحه اصلی ظاهر می‌شود</li>
            </ol>
            <p style="font-size:13px; color:#666; margin-top:15px;">
                نسخه iOS در App Store هم به‌زودی منتشر می‌شود:
            </p>
            <a href="${appStoreUrl}" target="_blank" 
               style="display:block; background:#000; color:#fff; padding:12px; border-radius:10px; text-decoration:none; text-align:center; font-weight:bold;">
               🍎 دریافت از App Store
            </a>
        </div>
    `;
    showModal(html);
}

function showDesktopGuide() {
    const html = `
        <div style="padding:20px; text-align:center;">
            <h3>💻 نسخه دسکتاپ</h3>
            <p>برای نصب اپلیکیشن، این آدرس را در موبایل خود باز کنید:</p>
            <div style="background:#f0f0f0; padding:15px; border-radius:10px; font-family:monospace; font-size:14px; word-break:break-all;">
                ${window.location.origin}/cargos
            </div>
            <p style="font-size:12px; color:#666; margin-top:15px;">
                یا با مرورگر Chrome روی آیکون <b>نصب</b> در نوار آدرس کلیک کنید.
            </p>
        </div>
    `;
    showModal(html);
}

function showModal(content) {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position:fixed; top:0; left:0; width:100%; height:100%;
        background:rgba(0,0,0,0.6); z-index:99999;
        display:flex; align-items:center; justify-content:center;
        padding:20px; box-sizing:border-box;
    `;
    modal.innerHTML = `
        <div style="background:#fff; border-radius:16px; max-width:400px; width:100%; position:relative; direction:rtl;">
            <button onclick="this.parentElement.parentElement.remove()" 
                    style="position:absolute; top:10px; left:10px; background:#f0f0f0; border:none; width:32px; height:32px; border-radius:50%; cursor:pointer; font-size:18px; z-index:1;">✕</button>
            ${content}
        </div>
    `;
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.remove();
    });
    document.body.appendChild(modal);
}

// تغییر متن دکمه بر اساس دستگاه
document.addEventListener('DOMContentLoaded', function() {
    const device = detectDevice();
    const btnText = document.getElementById('downloadBtnText');
    if (device === 'android') btnText.textContent = '📱 دانلود برای اندروید';
    else if (device === 'ios') btnText.textContent = '🍎 نصب روی iPhone';
    else btnText.textContent = '💻 دریافت اپلیکیشن';
});
</script>
</body>
</html>