<?php
 $error = $_SESSION['login-error'] ?? null;
 unset($_SESSION['login-error']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <link rel="stylesheet" href="belajar.css">
</head>
<body>
    <?php if ($error): ?>
        <!-- htmlspecialchars mengubah karakter berbahaya (< > ") jadi teks biasa.
             Wajib dipakai setiap menampilkan data dinamis, supaya tidak kena serangan XSS. -->
        <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method = "POST" action="index.php?page=login-process">
        <label>Username<br>
        <input type="username" name="username" required></label>
        <br>
        <label>Password<br>
        <input type="password" name="password" required></label>
        <button type="submit">Login </button>
</form>
<script src="belajar.js"></script>
</body>
</html>