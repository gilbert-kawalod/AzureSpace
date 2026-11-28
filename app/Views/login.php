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
</head>
<body>
    <?php if ($error): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" action="index.php?page=login-process">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <label>
            Email / username<br>
            <input type="text" name="username" autocomplete="username" required>
        </label>
        <br>
        <label>
            Password<br>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit">Masuk</button>
    </form>
</body>
</html>