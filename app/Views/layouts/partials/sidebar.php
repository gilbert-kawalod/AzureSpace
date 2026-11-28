<?php
$role = $_SESSION['user']['role'] ?? '';
$userName = $_SESSION['user']['name'] ?? '';
$csrfToken = Csrf::token();
$navigationItems = [
    'dashboard' => 'Dashboard',
    'reservations' => 'Reservasi',
    'schedule' => 'Jadwal Ruangan',
];

if ($role === 'manager') {
    $navigationItems['reports'] = 'Laporan';
    $navigationItems['settings'] = 'Pengaturan';
}
?>
<aside class="sidebar">
    <a class="brand" href="index.php?page=dashboard" aria-label="AzureSpace">
        <img src="assets/images/azure-space-logo.png" alt="AzureSpace">
    </a>

    <div class="sidebar-section-label">WORKSPACE</div>
    <nav class="sidebar-nav" aria-label="Navigasi utama">
        <?php foreach ($navigationItems as $route => $label): ?>
            <a
                class="nav-link<?= $page === $route ? ' is-active' : '' ?>"
                href="index.php?page=<?= htmlspecialchars($route, ENT_QUOTES, 'UTF-8') ?>"
                <?= $page === $route ? 'aria-current="page"' : '' ?>
            ><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-account">
        <div class="account-copy">
            <strong><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <form class="logout-form" method="post" action="index.php?page=logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button class="logout-link" type="submit" aria-label="Keluar" title="Keluar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path>
                </svg>
            </button>
        </form>
    </div>
</aside>
