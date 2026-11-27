<?php

class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: index.php?page=login');
            exit;
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();

        $userRole = $_SESSION['user']['role'] ?? null;

        if (!is_string($userRole) || !in_array($userRole, $roles, true)) {
            http_response_code(403);
            exit('Forbidden');
        }
    }
}