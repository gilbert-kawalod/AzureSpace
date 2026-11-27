<?php

ini_set('display_errors', 1);
error_reporting(E_ALL); // Temporary pls delete this after development

session_start();
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Models/User.php';
require BASE_PATH . '/app/Controller/AuthController.php';
require BASE_PATH . '/app/Controller/DashboardController.php';

$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login');

switch ($page) {
    case 'login':
        (new AuthController)->showLogin();
        break;
    case 'login-process':
        (new AuthController)->loginProcess();
        break;
    case 'dashboard':
    case 'reservations':
    case 'schedule':
    case 'reports':
    case 'settings':
        (new DashboardController)->index($page);
        break;
    case 'logout':
        (new AuthController)->logout();
        break;
    default:
        http_response_code(404);
        exit('Page not found');
}
