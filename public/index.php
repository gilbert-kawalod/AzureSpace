<?php

ini_set('display_errors', 1);
error_reporting(E_ALL); // Temporary pls delete this after development

session_start();
define('BASE_PATH', dirname(__DIR__));

$page = $_GET['page'] ?? 'login';

require BASE_PATH . './config/database.php';
require BASE_PATH . './app/AuthController';

$page = $_GET['page'] ?? 'login';

switch ($page) {
    case 'login':
        (new AuthController)->showLogin();
        break;
}
