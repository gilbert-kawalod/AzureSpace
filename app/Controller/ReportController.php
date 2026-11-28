<?php

class ReportController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager');

        $month = $_GET['month'] ?? date('Y-m');
        if (
            !is_string($month)
            || !preg_match('/^(?:1\d{3}|[2-9]\d{3})-(?:0[1-9]|1[0-2])$/D', $month)
        ) {
            http_response_code(400);
            exit('Invalid report month');
        }

        $periodStart = $month . '-01';
        $periodEnd = (new DateTimeImmutable($periodStart))
            ->modify('first day of next month')
            ->format('Y-m-d');
        $monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $this->renderWorkspace(
            'reports',
            'Laporan',
            'reports/index.php',
            [
                'month' => $month,
                'monthLabel' => $monthNames[(int) substr($month, 5, 2)] . ' ' . substr($month, 0, 4),
                'summary' => Report::getSummary($periodStart, $periodEnd),
                'statusCounts' => Report::getStatusCounts($periodStart, $periodEnd),
                'roomUsage' => Report::getRoomUsage($periodStart, $periodEnd),
                'overdueUnpaid' => Report::getOverdueUnpaidReservations(date('Y-m-d'), date('H:i:s')),
            ]
        );
    }
}
