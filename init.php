<?php
// init.php — بارگذاری مرکزی همه فایل‌ها

if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Tehran');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============ تنظیمات ============
define('DB_HOST', 'localhost');
define('DB_NAME', 'cargo_transport');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '');  // اگر در پوشه است: '/cargo'
define('SITE_NAME', 'سامانه حمل و نقل بار');
define('DEBUG', true);   // در هاست: false

// زرین‌پال
define('ZARINPAL_MERCHANT', 'XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX');
define('ZARINPAL_SANDBOX', true);

// ============ اتصال دیتابیس ============
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        )
    );
    $pdo->exec("SET time_zone = '+03:30'");
} catch (PDOException $e) {
    die("خطا در اتصال به دیتابیس");
}

// ============ لود فایل‌های کمکی ============
require_once __DIR__ . '/incloads/jalali.php';
require_once __DIR__ . '/incloads/vehicles.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/incloads/sms.php';
require_once __DIR__ . '/incloads/payment.php';

// ============ 🔧 اصلاح خودکار Session ============
if (isset($_SESSION['username']) && empty($_SESSION['user_id'])) {
    $phone = isset($_SESSION['phone']) ? $_SESSION['phone'] : '';
    if ($phone) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute(array($phone));
        $u = $stmt->fetch();
        if ($u) {
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['username'] = $u['username'];
            $_SESSION['full_name'] = $u['full_name'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['phone'] = $u['phone'];
            $_SESSION['avatar'] = $u['avatar'];
        }
    }
}

// ============ هندلر خطا ============
if (!DEBUG) {
    error_reporting(0);
    ini_set('display_errors', 0);
    
    set_exception_handler(function($e) {
        $dir = __DIR__ . '/logs';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($dir . '/cargo/errors.log',
            date('Y-m-d H:i:s') . " | " . $e->getMessage() . 
            " in " . $e->getFile() . ":" . $e->getLine() . PHP_EOL, FILE_APPEND);
        header('Location: ' . BASE_URL . '/cargo/error.php?code=500');
        exit;
    });
}