<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$code = isset($_GET['code']) ? (int)$_GET['code'] : 500;
$messages = array(
    400 => array('title'=>'درخواست نامعتبر','desc'=>'درخواست شما قابل پردازش نیست.','icon'=>'bi-exclamation-octagon'),
    403 => array('title'=>'دسترسی غیرمجاز','desc'=>'شما اجازه دسترسی ندارید.','icon'=>'bi-shield-x'),
    404 => array('title'=>'صفحه یافت نشد','desc'=>'صفحه مورد نظر وجود ندارد.','icon'=>'bi-search'),
    500 => array('title'=>'خطای سرور','desc'=>'مشکلی پیش آمده. لطفاً بعداً تلاش کنید.','icon'=>'bi-exclamation-triangle'),
);
$info = isset($messages[$code]) ? $messages[$code] : $messages[500];
$baseUrl = defined('BASE_URL') ? BASE_URL : '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $info['title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <style>
        * { font-family: 'Vazirmatn', Tahoma, sans-serif; }
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; }
        .error-card { background: #fff; border-radius: 24px; padding: 40px 24px; text-align: center;
                      max-width: 450px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
        .error-icon { width: 110px; height: 110px; border-radius: 50%;
                      background: linear-gradient(135deg, #f8d7da, #f5c2c7);
                      color: #dc3545; display: flex; align-items: center; justify-content: center;
                      margin: 0 auto 24px; font-size: 3.5rem; }
        .error-code { font-size: 4rem; font-weight: 900;
                      background: linear-gradient(135deg, #0d6efd, #0a58ca);
                      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
                      margin-bottom: 8px; line-height: 1; }
        .error-title { font-size: 1.4rem; font-weight: 700; margin-bottom: 12px; }
        .error-desc { color: #6c757d; margin-bottom: 28px; }
        .btn-action { padding: 12px 28px; border-radius: 12px; font-weight: 600;
                      text-decoration: none; display: inline-flex; align-items: center;
                      gap: 8px; margin: 4px; }
        .btn-primary-custom { background: #0d6efd; color: #fff; }
        .btn-primary-custom:hover { background: #0a58ca; color: #fff; }
        .btn-outline-custom { background: #fff; color: #0d6efd; border: 2px solid #0d6efd; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon"><i class="bi <?= $info['icon'] ?>"></i></div>
        <div class="error-code"><?= $code ?></div>
        <div class="error-title"><?= $info['title'] ?></div>
        <div class="error-desc"><?= $info['desc'] ?></div>
        <div>
            <a href="<?= $baseUrl ?>/dashboard.php" class="btn-action btn-primary-custom">
                <i class="bi bi-house-door"></i> داشبورد
            </a>
            <a href="javascript:history.back()" class="btn-action btn-outline-custom">
                <i class="bi bi-arrow-right"></i> بازگشت
            </a>
        </div>
    </div>
</body>
</html>