<?php
require_once __DIR__ . '/../init.php';

if (isLoggedIn()) redirect('./dashboard.php');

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
        
        <div class="text-center">
            <a href="register.php" class="btn btn-outline-primary btn-sm">ثبت‌نام</a>
        </div>
    </div>
    <!-- دکمه دانلود اپلیکیشن -->
<div class="app-download-section">
    <div class="app-download-card">
        <div class="app-icon">🚛</div>
        <div class="app-info">
            <h4>اپلیکیشن سامانه حمل و نقل بار</h4>
            <p>دانلود و نصب روی موبایل</p>
        </div>
        <a href="#" class="btn-download" id="downloadBtn">
            <span>⬇️</span>
            <span id="downloadBtnText">دانلود اپلیکیشن</span>
        </a>
    </div>
</div>

<style>
.app-download-section { margin-top: 24px; }
.app-download-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 16px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    box-shadow: 0 8px 24px rgba(102,126,234,0.3);
    color: #fff;
    direction: rtl;
}
.app-icon { font-size: 36px; flex-shrink: 0; }
.app-info { flex: 1; min-width: 160px; }
.app-info h4 { margin: 0 0 4px; font-size: 15px; font-weight: 700; }
.app-info p { margin: 0; font-size: 12px; opacity: 0.9; }
.btn-download {
    background: #fff;
    color: #667eea;
    padding: 11px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
}
.btn-download:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.2); }

.modal-backdrop {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.65);
    display: flex; align-items: center; justify-content: center;
    padding: 20px; z-index: 99999;
    direction: rtl;
}
.modal-content {
    background: #fff;
    border-radius: 18px;
    padding: 24px;
    max-width: 420px;
    width: 100%;
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
}
.modal-close {
    position: absolute; top: 12px; left: 12px;
    background: #f0f0f0; border: none;
    width: 34px; height: 34px; border-radius: 50%;
    font-size: 18px; cursor: pointer;
}
.modal-content h3 { margin: 0 0 16px; font-size: 17px; }
.download-option {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    text-decoration: none;
    color: #fff; font-weight: 700;
    margin-bottom: 10px;
    transition: transform 0.15s;
}
.download-option:hover { transform: translateX(-3px); }
.download-option .opt-icon { font-size: 24px; }
.download-option.play { background: #000; }
.download-option.bazaar { background: #4caf50; }
.download-option.apk { background: #ff9800; }
.download-option.store { background: #000; }
.guide-box {
    background: #f7f9fc;
    border-radius: 12px;
    padding: 16px;
    font-size: 13px;
    line-height: 1.9;
}
.guide-box ol { padding-right: 18px; margin: 8px 0; }
.guide-box li { margin-bottom: 6px; }
.qr-wrap { text-align: center; padding: 10px 0; }
.qr-wrap img { max-width: 200px; border-radius: 12px; }
</style>
</div>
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
<script>
// ============ تنظیمات — اینجا را ویرایش کن ============
const CONFIG = {
    PLAY_STORE_URL: 'https://play.google.com/store/apps/details?id=com.yourcompany.cargos',
    BAZAAR_URL: 'https://cafebazaar.ir/app/com.yourcompany.cargos',
    APK_URL: '/cargos/downloads/cargos-latest.apk',
    APP_STORE_URL: 'https://apps.apple.com/app/id0000000000',
    // برای QR code از لوکال، IP کامپیوترت را بگذار:
    LOCAL_IP: '10.214.153.8',  // ← این را عوض کن!
    LOCAL_PORT: '80'
};
// =====================================================

function detectDevice() {
    const ua = navigator.userAgent || '';
    if (/iPad|iPhone|iPod/.test(ua) && !window.MSStream) return 'ios';
    if (/android/i.test(ua)) return 'android';
    return 'desktop';
}

document.getElementById('downloadBtn').addEventListener('click', function(e) {
    e.preventDefault();
    const device = detectDevice();
    
    if (device === 'android') showAndroidModal();
    else if (device === 'ios') showIosModal();
    else showDesktopModal();
});

function showAndroidModal() {
    const html = `
        <h3>📱 نصب روی اندروید</h3>
        <a href="${CONFIG.PLAY_STORE_URL}" target="_blank" rel="noopener" class="download-option play">
            <span class="opt-icon">▶️</span> Google Play
        </a>
        <a href="${CONFIG.BAZAAR_URL}" target="_blank" rel="noopener" class="download-option bazaar">
            <span class="opt-icon">🏪</span> کافه بازار
        </a>
        <a href="${CONFIG.APK_URL}" download class="download-option apk">
            <span class="opt-icon">⬇️</span> دانلود مستقیم APK
        </a>
        <p style="font-size:12px; color:#888; margin-top:12px; text-align:center;">
            در صورت عدم دسترسی به استورها، APK را مستقیم دانلود کنید
        </p>
    `;
    openModal(html);
}

function showIosModal() {
    const html = `
        <h3>🍎 نصب روی iPhone</h3>
        <div class="guide-box">
            <p><b>روش ۱ — نصب سریع (PWA):</b></p>
            <ol>
                <li>این صفحه را در <b>Safari</b> باز کن</li>
                <li>دکمه <b>اشتراک‌گذاری</b> (مربع با فلش ↑) را بزن</li>
                <li>گزینه <b>Add to Home Screen</b> را انتخاب کن</li>
                <li>روی <b>Add</b> بزن — آیکون نصب می‌شود ✅</li>
            </ol>
            <hr style="border:none; border-top:1px solid #e0e0e0; margin:14px 0;">
            <p><b>روش ۲ — App Store (به‌زودی):</b></p>
            <a href="${CONFIG.APP_STORE_URL}" target="_blank" rel="noopener" class="download-option store" style="margin-top:8px;">
                <span class="opt-icon">🍎</span> App Store
            </a>
        </div>
    `;
    openModal(html);
}

function showDesktopModal() {
    // تشخیص: آیا از لوکال باز شده؟
    const isLocal = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
    const mobileUrl = isLocal 
        ? `http://${CONFIG.LOCAL_IP}:${CONFIG.LOCAL_PORT}/cargos`
        : `${location.origin}/cargos`;
    
    const qrSrc = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(mobileUrl)}`;
    
    const html = `
        <h3>💻 دریافت اپلیکیشن</h3>
        ${isLocal ? `
            <p style="font-size:13px; color:#666; margin:0 0 12px;">
                📡 چون روی شبکه لوکال هستی، با موبایلی که به <b>همان وای‌فای</b> وصل است، این QR را اسکن کن:
            </p>
            <div class="qr-wrap">
                <img src="${qrSrc}" alt="QR Code">
                <p style="font-size:12px; color:#888; margin-top:8px; word-break:break-all;">${mobileUrl}</p>
            </div>
            <p style="font-size:12px; color:#888;">
                ⚠️ IP کامپیوترت را در کد تنظیمات (<code>CONFIG.LOCAL_IP</code>) بگذار.
            </p>
        ` : `
            <div class="guide-box">
                <p>برای نصب، این آدرس را در موبایل خود باز کن:</p>
                <div style="background:#fff; padding:10px; border-radius:8px; text-align:center; font-family:monospace; margin:10px 0; word-break:break-all;">
                    ${mobileUrl}
                </div>
            </div>
            <div class="qr-wrap">
                <img src="${qrSrc}" alt="QR">
            </div>
        `}
        <hr style="border:none; border-top:1px solid #e0e0e0; margin:14px 0;">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="${CONFIG.PLAY_STORE_URL}" target="_blank" class="download-option play" style="flex:1; justify-content:center; margin:0;">
                <span>▶️</span> Play
            </a>
            <a href="${CONFIG.BAZAAR_URL}" target="_blank" class="download-option bazaar" style="flex:1; justify-content:center; margin:0;">
                <span>🏪</span> بازار
            </a>
        </div>
    `;
    openModal(html);
}

function openModal(content) {
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop';
    backdrop.innerHTML = `
        <div class="modal-content">
            <button class="modal-close" onclick="this.closest('.modal-backdrop').remove()">✕</button>
            ${content}
        </div>
    `;
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) backdrop.remove();
    });
    document.body.appendChild(backdrop);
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