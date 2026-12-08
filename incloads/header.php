<?php
require_once __DIR__ . '/../init.php';
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);

$unreadMsgs = 0;
$unreadOffers = 0;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute(array($user['id']));
    $unreadMsgs = (int)$stmt->fetchColumn();
    
    if (in_array($user['role'], array('CargoOwner','FreightCompany'))) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM cargo_offers o 
            INNER JOIN cargos c ON o.cargo_id = c.id 
            WHERE c.owner_id = ? AND o.status = 'pending'");
        $stmt->execute(array($user['id']));
        $unreadOffers = (int)$stmt->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d6efd">
    <title><?= e(isset($pageTitle) ? $pageTitle : SITE_NAME) ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/style.css" rel="stylesheet">
    
    <link rel="manifest" href="/manifest.json">
</head>
<body>

<?php if (isLoggedIn()): ?>
<header class="topbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <button class="menu-btn" id="menuToggle"><i class="bi bi-list"></i></button>
        <a href="<?= BASE_URL ?>/dashboard.php" class="brand">
            <i class="bi bi-truck"></i> <?= SITE_NAME ?>
        </a>
        <div class="d-flex gap-2 align-items-center">
            <?php if ($unreadMsgs > 0): ?>
                <a href="<?= BASE_URL ?>/cargos/cargo-chats.php" class="icon-btn">
                    <i class="bi bi-chat-dots"></i>
                    <span class="badge-count"><?= $unreadMsgs ?></span>
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/incloads/profile.php">
                <img src="<?= avatarUrl($user['avatar']) ?>" class="topbar-avatar">
            </a>
        </div>
    </div>
</header>

<div class="overlay" id="overlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="<?= avatarUrl($user['avatar']) ?>" class="sidebar-avatar">
        <h6><?= e($user['full_name']) ?></h6>
        <small><?= roleLabel($user['role']) ?></small>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-house-door"></i> داشبورد
        </a>
        <a href="<?= BASE_URL ?>/cargos/cargo-list.php" class="<?= $currentPage === 'cargo-list.php' ? 'active' : '' ?>">
            <i class="bi bi-list-ul"></i> لیست بارها
        </a>
        <?php if ($user['role'] !== 'Driver'): ?>
        <a href="<?= BASE_URL ?>/cargos/cargo-create.php" class="<?= $currentPage === 'cargo-create.php' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle"></i> ثبت بار
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/cargos/cargo-my.php?filter=all">
            <i class="bi bi-box-seam"></i> بارهای من
        </a>
        <?php if ($user['role'] === 'Driver'): ?>
        <a href="<?= BASE_URL ?>/cargos/cargo-offers.php?mine=1">
            <i class="bi bi-tags"></i> پیشنهادهای من
        </a>
        <?php endif; ?>
        <?php if (in_array($user['role'], array('CargoOwner','FreightCompany'))): ?>
        <a href="<?= BASE_URL ?>/cargos/cargo-offers.php" class="<?= $currentPage === 'cargo-offers.php' ? 'active' : '' ?>">
            <i class="bi bi-cash-coin"></i> پیشنهادات
            <?php if ($unreadOffers > 0): ?>
                <span class="badge bg-danger ms-auto"><?= $unreadOffers ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/cargos/cargo-chats.php" class="<?= $currentPage === 'cargo-chats.php' ? 'active' : '' ?>">
            <i class="bi bi-chat-dots"></i> پیام‌ها

            <?php if ($unreadMsgs > 0): ?>
                <span class="badge bg-danger ms-auto"><?= $unreadMsgs ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/incloads/payments.php" class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">
            <i class="bi bi-credit-card"></i> پرداخت‌ها
        </a>
        <hr class="my-2 opacity-25">
        <?php if ($user['role'] === 'Driver'): ?>
        <a href="<?= BASE_URL ?>/incloads/driver-profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> پروفایل
        </a>
        <?php else: ?>
        <a href="<?= BASE_URL ?>/incloads/business-profill.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> پروفایل
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/incloads/report.php">
            <i class="bi bi-bug"></i> گزارش مشکل
        </a>
        <?php if ($user['role'] === 'Admin'): ?>
        <a href="<?= BASE_URL ?>/admin/admin-reports.php">
            <i class="bi bi-flag"></i> مدیریت گزارش‌ها
        </a>
         <?php endif; ?>
        <hr class="my-2 opacity-25">
        <a href="<?= BASE_URL ?>/incloads/logout.php" class="text-danger">
            <i class="bi bi-box-arrow-left"></i> خروج
        </a>
    </nav>
</aside>
<?php endif; ?>

<main class="main-content">
    <div class="container py-3">
        <?php if ($m = flash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill"></i> <?= e($m) ?>
                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($m = flash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= e($m) ?>
                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>