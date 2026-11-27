<?php

class ReservationController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $filters = $this->getFilters();
        $this->renderWorkspace(
            'reservations',
            'Reservasi',
            'reservations/index.php',
            [
                'filters' => $filters,
                'rooms' => Reservation::getActiveRooms(),
                'reservations' => Reservation::getFiltered($filters),
            ]
        );
    }

    public function create(): void
    {
        Auth::requireRole('manager', 'resepsionis');
        $this->renderWorkspace('reservations', 'Reservasi Baru');
    }

    public function edit(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $reservationId = $_GET['id'] ?? '';
        if (!is_string($reservationId) || !ctype_digit($reservationId) || (int) $reservationId < 1) {
            http_response_code(400);
            exit('Invalid reservation ID');
        }

        $this->renderWorkspace('reservations', 'Edit Reservasi');
    }

    private function getFilters(): array
    {
        $search = $_GET['search'] ?? '';
        $date = $_GET['date'] ?? '';
        $roomId = $_GET['room_id'] ?? '';
        $status = $_GET['status'] ?? '';

        if (!is_string($search) || !is_string($date) || !is_string($roomId) || !is_string($status)) {
            http_response_code(400);
            exit('Invalid reservation filter');
        }

        if ($date !== '') {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
                http_response_code(400);
                exit('Invalid date');
            }
        }

        if ($roomId !== '' && (!ctype_digit($roomId) || (int) $roomId < 1)) {
            http_response_code(400);
            exit('Invalid room');
        }

        $validStatuses = ['ordered', 'completed', 'cancelled'];
        if ($status !== '' && !in_array($status, $validStatuses, true)) {
            http_response_code(400);
            exit('Invalid status');
        }

        return [
            'search' => trim($search),
            'date' => $date,
            'room_id' => $roomId === '' ? '' : (int) $roomId,
            'status' => $status,
        ];
    }
}
