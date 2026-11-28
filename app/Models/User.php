<?php

class User
{
    public static function searchByUsername(string $username): array|false
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT id, name, password, role
             FROM users
             WHERE username = :username AND status = 1'
        );
        $stmt->execute(['username' => $username]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}