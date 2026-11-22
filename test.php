<?php
header('Content-Type: text/html; charset=utf-8');
echo "<div style='font-family:Tahoma;direction:rtl;padding:20px;max-width:800px;margin:auto'>";
echo "<h2>🔍 بررسی نهایی PWA</h2>";

echo "<h3>1. فایل‌ها:</h3>";
echo "<ul>";
$files = array(
    'manifest.json',
    'service-worker.js',
    'assets/icon-192.png',
    'assets/icon-512.png',
);
foreach ($files as $f) {
    $path = __DIR__ . '/' . $f;
    if (file_exists($path)) {
        echo "<li style='color:green'>✅ <b>$f</b> — " . round(filesize($path)/1024, 1) . " KB</li>";
    } else {
        echo "<li style='color:red'>❌ <b>$f</b> — وجود ندارد!</li>";
    }
}
echo "</ul>";

echo "<h3>2. محتوای manifest.json:</h3>";
if (file_exists(__DIR__ . '/manifest.json')) {
    $content = file_get_contents(__DIR__ . '/manifest.json');
    
    // چک BOM
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        echo "<div style='background:#f8d7da;padding:10px;border-radius:8px'>";
        echo "❌ فایل BOM دارد! با UTF-8 بدون BOM ذخیره کن.";
        echo "</div>";
    } else {
        echo "✅ BOM ندارد<br>";
    }
    
    $data = json_decode($content, true);
    if ($data) {
        echo "✅ JSON معتبر<br>";
        echo "<ul>";
        echo "<li>name: " . (isset($data['name']) ? $data['name'] : '❌') . "</li>";
        echo "<li>start_url: " . (isset($data['start_url']) ? $data['start_url'] : '❌') . "</li>";
        echo "<li>display: " . (isset($data['display']) ? $data['display'] : '❌') . "</li>";
        echo "<li>icons: " . (isset($data['icons']) ? count($data['icons']) . " تا" : '❌') . "</li>";
        echo "</ul>";
    } else {
        echo "❌ JSON نامعتبر!<br>";
        echo "خطا: " . json_last_error_msg() . "<br>";
        echo "<pre style='background:#fff;padding:15px;direction:ltr;border-radius:8px;overflow:auto'>";
        echo htmlspecialchars(substr($content, 0, 500));
        echo "</pre>";
    }
}

echo "<h3>3. تست دسترسی از مرورگر:</h3>";
$manifestUrl = (isset($_SERVER['HTTPS'])?'https':'http').'://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/manifest.json';
echo "آدرس manifest: <a href='$manifestUrl' target='_blank' dir='ltr'>$manifestUrl</a><br>";
echo "این لینک را کلیک کن — اگر JSON نمایش داد، مرورگر می‌تواند بخواند.";

echo "<h3>4. آیکون‌ها:</h3>";
$icon192 = (isset($_SERVER['HTTPS'])?'https':'http').'://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/assets/icon-192.png';
$icon512 = (isset($_SERVER['HTTPS'])?'https':'http').'://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/assets/icon-512.png';
echo "<a href='$icon192' target='_blank'>icon-192</a> | ";
echo "<a href='$icon512' target='_blank'>icon-512</a>";

echo "<h3>5. تست PWA:</h3>";
echo "پس از رفع خطاها، این مراحل را انجام بده:<br>";
echo "<ol>";
echo "<li>F12 → Application → Manifest → چک کن بدون خطا باشد</li>";
echo "<li>F12 → Application → Service Workers → ثبت شده باشد</li>";
echo "<li>F12 → Console → خطای قرمز نباشد</li>";
echo "<li>مرورگر را Refresh کن (Ctrl+Shift+R)</li>";
echo "</ol>";

echo "</div>";