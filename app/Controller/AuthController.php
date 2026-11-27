<?php

class AuthController{
    public function showLogin(){
        if (Auth::check()){
            header('Location: index.php?page=dashboard');
        }
        require BASE_PATH . '/app/Views/login.php';
    }

    public function loginProcess(){
        $username =trim($_POST['username'] ?? '');
        $password =$_POST['password'] ?? '';

        if ($username === '' && $password === ''){
            $_SESSION['login-error'] = 'Email dan pasword wajib di isi.';
            header('Location: index.php?page=login');
        }
        $user = User::searchByUsername($username);

        if ($user && password_verify($password,$user['password'])){
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'role' => $user['role'],
                'name' => $user['name'],
            ];
            header('Location: index.php?page=dashboard');
            exit;
        }
        $_SESSION['login-error'] = 'Username atau password salah';
        header('Location: index.php?page=login');
        
        exit;
    }

    public function logout() {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }
}