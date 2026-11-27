<?php

class ScheduleController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $requestedDate = $_GET['date'] ?? date('Y-m-d');
        $selectedDate = is_string($requestedDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate)
            : false;

        if ($selectedDate === false || $selectedDate->format('Y-m-d') !== $requestedDate) {
            http_response_code(400);
            exit('Invalid date');
        }

        $date = $selectedDate->format('Y-m-d');
        $this->renderWorkspace(
            'schedule',
            'Jadwal Ruangan',
            'schedule/index.php',
            [
                'selectedDate' => $date,
                'previousDate' => $selectedDate->modify('-1 day')->format('Y-m-d'),
                'nextDate' => $selectedDate->modify('+1 day')->format('Y-m-d'),
                'rooms' => Schedule::getReservationsForDate($date),
            ]
        );
    }
}
