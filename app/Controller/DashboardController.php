<?php

class DashboardController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $dashboardData = [
            'summary' => Dashboard::getSummary(),
            'todaySchedule' => Dashboard::getTodaySchedule(),
            'roomUsage' => Dashboard::getMonthlyRoomUsage(),
            'recentReservations' => Dashboard::getRecentReservations(),
        ];

        $this->renderWorkspace('dashboard', 'Dashboard', 'dashboard/dashboard.php', $dashboardData);
    }
}