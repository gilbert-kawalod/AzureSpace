<?php

class DashboardController
{
    public function index(string $page = 'dashboard'): void
    {
        $pages = [
            'dashboard' => [
                'title' => 'Dashboard',
                'roles' => ['manager', 'resepsionis'],
            ],
            'reservations' => [
                'title' => 'Reservasi',
                'roles' => ['manager', 'resepsionis'],
            ],
            'schedule' => [
                'title' => 'Jadwal Ruangan',
                'roles' => ['manager', 'resepsionis'],
            ],
            'reports' => [
                'title' => 'Laporan',
                'roles' => ['manager'],
            ],
            'settings' => [
                'title' => 'Pengaturan',
                'roles' => ['manager'],
            ],
        ];

        if (!isset($pages[$page])) {
            http_response_code(404);
            exit('Page not found');
        }

        Auth::requireRole(...$pages[$page]['roles']);

        $pageTitle = $pages[$page]['title'];
        require BASE_PATH . '/app/Views/layouts/workspace.php';
    }
}