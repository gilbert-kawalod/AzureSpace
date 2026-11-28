<?php

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: index.php?page=dashboard');
            exit;
        }

        $csrfToken = Csrf::token();
        require BASE_PATH . '/app/Views/login.php';
    }

    public function loginProcess(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectToLogin('Sesi formulir tidak valid. Silakan coba lagi.');
        }

        $username = $_POST['username'] ?? null;
        $password = $_POST['password'] ?? null;
        if (!is_string($username) || !is_string($password)) {
            $this->redirectToLogin('Data login tidak valid.');
        }

        $username = trim($username);
        if ($username === '' || $password === '') {
            $this->redirectToLogin('Username dan password wajib diisi.');
        }

        $user = User::searchByUsername($username);

        if ($user !== false && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'role' => $user['role'],
                'name' => $user['name'],
            ];
            header('Location: index.php?page=dashboard');
            exit;
        }

        $this->redirectToLogin('Username atau password salah.');
    }

    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        $_SESSION = [];
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }

    private function redirectToLogin(string $message): void
    {
        $_SESSION['login-error'] = $message;
        header('Location: index.php?page=login');
        exit;
    }
}