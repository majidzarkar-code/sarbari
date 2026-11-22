</div>
</main>

<?php if (isLoggedIn()): ?>
<nav class="bottom-nav">
    <a href="<?= BASE_URL ?>/dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-house-door"></i><span>داشبورد</span>
    </a>
    <a href="<?= BASE_URL ?>/cargos/cargo-list.php" class="nav-item <?= $currentPage === 'cargo-list.php' ? 'active' : '' ?>">
        <i class="bi bi-list-ul"></i><span>بارها</span>
    </a>
    <?php if ($user['role'] !== 'Driver'): ?>
    <a href="<?= BASE_URL ?>/cargos/cargo-create.php" class="nav-item nav-add">
        <div class="add-circle"><i class="bi bi-plus-lg"></i></div>
        <span>ثبت</span>
    </a>
    <?php else: ?>
    <a href="<?= BASE_URL ?>/cargos/cargo-list.php" class="nav-item">
        <div class="add-circle-outline"><i class="bi bi-search"></i></div>
        <span>جستجو</span>
    </a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/cargos/cargo-chats.php" class="nav-item">
        <i class="bi bi-chat-dots"></i><span>پیام‌ها</span>
    </a>
    <a href="<?= BASE_URL ?>/incloads/profile.php" class="nav-item <?= $currentPage === '/incloads/profile.php' ? 'active' : '' ?>">
        <i class="bi bi-person"></i><span>پروفایل</span>
    </a>
</nav>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/app.js"></script>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= BASE_URL ?>/service-worker.js');
}
</script>
</body>
</html>