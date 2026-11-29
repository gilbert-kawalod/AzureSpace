<?php
$error = $_SESSION['login-error'] ?? null;
unset($_SESSION['login-error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | AzureSpace</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-body">
    <main class="login-page">
        <section class="login-panel">
            <header class="login-header">
                <h1>Masuk ke AzureSpace</h1>
            </header>

            <?php if ($error): ?>
                <p class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="login-form" method="post" action="index.php?page=login-process">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label class="login-field">
                    <span>Username</span>
                    <input type="text" name="username" autocomplete="username" required autofocus>
                </label>

                <label class="login-field">
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>

                <button class="login-submit" type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>