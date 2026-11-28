<?php

session_start();
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/Csrf.php';
require BASE_PATH . '/app/Models/User.php';
require BASE_PATH . '/app/Models/Dashboard.php';
require BASE_PATH . '/app/Models/Report.php';
require BASE_PATH . '/app/Models/Schedule.php';
require BASE_PATH . '/app/Models/Reservation.php';
require BASE_PATH . '/app/Models/Settings.php';
require BASE_PATH . '/app/Controller/BaseController.php';
require BASE_PATH . '/app/Controller/AuthController.php';
require BASE_PATH . '/app/Controller/DashboardController.php';
require BASE_PATH . '/app/Controller/ReservationController.php';
require BASE_PATH . '/app/Controller/ScheduleController.php';
require BASE_PATH . '/app/Controller/ReportController.php';
require BASE_PATH . '/app/Controller/SettingsController.php';

if (Auth::check()) {
    Reservation::completePastPaidReservations();
}

$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login');

switch ($page) {
    case 'login':
        (new AuthController)->showLogin();
        break;
    case 'login-process':
        (new AuthController)->loginProcess();
        break;
    case 'dashboard':
        (new DashboardController)->index();
        break;
    case 'reservations':
        (new ReservationController)->index();
        break;
    case 'reservation-create':
        (new ReservationController)->create();
        break;
    case 'reservation-edit':
        (new ReservationController)->edit();
        break;
    case 'reservation-cancel':
        (new ReservationController)->cancel();
        break;
    case 'schedule':
        (new ScheduleController)->index();
        break;
    case 'reports':
        (new ReportController)->index();
        break;
    case 'settings':
        (new SettingsController)->index();
        break;
    case 'settings-room-save':
        (new SettingsController)->saveRoom();
        break;
    case 'settings-room-delete':
        (new SettingsController)->deleteRoom();
        break;
    case 'settings-staff-save':
        (new SettingsController)->saveStaff();
        break;
    case 'logout':
        (new AuthController)->logout();
        break;
    default:
        http_response_code(404);
        exit('Page not found');
}
