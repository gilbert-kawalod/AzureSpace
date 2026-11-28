<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | AzureSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/workspace.css">
    <?php if ($page === 'dashboard'): ?>
        <link rel="stylesheet" href="assets/css/dashboard.css">
    <?php elseif ($page === 'schedule'): ?>
        <link rel="stylesheet" href="assets/css/schedule.css">
    <?php elseif ($page === 'reservations'): ?>
        <link rel="stylesheet" href="assets/css/reservations.css">
    <?php elseif ($page === 'reports'): ?>
        <link rel="stylesheet" href="assets/css/reports.css">
    <?php elseif ($page === 'settings'): ?>
        <link rel="stylesheet" href="assets/css/reservations.css">
        <link rel="stylesheet" href="assets/css/settings.css">
    <?php endif; ?>
    <script src="assets/js/workspace.js" defer></script>
    <?php if ($page === 'reservations'): ?>
        <script src="assets/js/reservations.js" defer></script>
    <?php elseif ($page === 'settings'): ?>
        <script src="assets/js/settings.js" defer></script>
    <?php endif; ?>
</head>
<body>
    <?php
    $weekdays = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $dateLabel = $weekdays[(int) date('N')] . ', ' . date('d') . ' ' . $months[(int) date('n')] . ' ' . date('Y');
    ?>
    <button class="sidebar-backdrop" type="button" aria-label="Tutup menu" data-sidebar-close></button>

    <?php require BASE_PATH . '/app/Views/layouts/partials/sidebar.php'; ?>

    <div class="workspace-main">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" data-sidebar-toggle>
                <span></span>
                <span></span>
                <span></span>
            </button>
            <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <time class="topbar-date" datetime="<?= date('Y-m-d') ?>"><?= $dateLabel ?></time>
        </header>

        <main class="page-content">
            <?php if ($contentViewPath !== null): ?>
                <?php require $contentViewPath; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
