<?php
require __DIR__ . '/config/database.php';

$akun = [
    ['Jane Doe', 'manager', 'manager123', 'manager', 1],
    ['John Doe', 'resepsionis', 'resepsinois123', 'resepsionis', 1],
];
$cek = $pdo->prepare('SELECT id FROM users WHERE username = ?');
$insert = $pdo->prepare(
    'INSERT INTO users (name, username, password, role, status) VALUES (?, ?, ?, ?, ?)'
);

foreach ($akun as [$name, $username, $pass, $role, $status]) {
    $cek->execute([$username]);

    if ($cek->fetch()) {
        continue;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $insert->execute([$name, $username, $hash, $role, $status]);
}
echo "Seed berhasil";


