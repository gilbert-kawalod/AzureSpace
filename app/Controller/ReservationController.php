<?php

class ReservationController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $filters = $this->getFilters();
        $rooms = Reservation::getActiveRooms();
        $createForm = $_SESSION['reservation_form'] ?? [];
        $createError = $_SESSION['reservation_error'] ?? null;
        $createSuccess = $_SESSION['reservation_success'] ?? null;
        $requestedCreate = $_GET['create'] ?? '';
        $requestedEdit = $_GET['edit'] ?? '';
        $editReservation = null;
        $editRooms = [];
        $editForm = [];
        $editError = null;

        if (!is_string($requestedEdit)) {
            http_response_code(400);
            exit('Invalid reservation ID');
        }

        if ($requestedEdit !== '') {
            if (!ctype_digit($requestedEdit) || (int) $requestedEdit < 1) {
                http_response_code(400);
                exit('Invalid reservation ID');
            }

            $editReservation = Reservation::getById((int) $requestedEdit);
            if ($editReservation === false) {
                http_response_code(404);
                exit('Reservation not found');
            }
            $this->ensureReservationIsEditable($editReservation);

            $editRooms = $rooms;
            if (!in_array((int) $editReservation['room_id'], array_column($editRooms, 'id'), true)) {
                array_unshift($editRooms, [
                    'id' => (int) $editReservation['room_id'],
                    'room_name' => $editReservation['room_name'],
                    'rate_per_hour' => (float) $editReservation['rate_per_hour'],
                ]);
            }

            $editForm = $_SESSION['reservation_edit_form'] ?? [];
            $editError = $_SESSION['reservation_edit_error'] ?? null;
            unset($_SESSION['reservation_edit_form'], $_SESSION['reservation_edit_error']);
        }

        unset(
            $_SESSION['reservation_form'],
            $_SESSION['reservation_error'],
            $_SESSION['reservation_success']
        );

        $this->renderWorkspace(
            'reservations',
            'Reservasi',
            'reservations/index.php',
            [
                'filters' => $filters,
                'rooms' => $rooms,
                'reservations' => Reservation::getFiltered($filters),
                'createForm' => is_array($createForm) ? $createForm : [],
                'createError' => is_string($createError) ? $createError : null,
                'createSuccess' => is_string($createSuccess) ? $createSuccess : null,
                'createModalOpen' => $requestedEdit === ''
                    && ($requestedCreate === '1' || is_string($createError)),
                'csrfToken' => Csrf::token(),
                'editReservation' => $editReservation,
                'editRooms' => $editRooms,
                'editForm' => is_array($editForm) ? $editForm : [],
                'editError' => is_string($editError) ? $editError : null,
            ]
        );
    }

    public function create(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: index.php?page=reservations&create=1');
            exit;
        }

        $formData = $this->getCreateFormData();
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (!Csrf::verify($submittedToken)) {
            $this->redirectCreateWithError('Sesi formulir tidak valid. Silakan coba lagi.', $formData);
        }

        $validationError = $this->validateReservationFields($formData);
        if ($validationError !== null) {
            $this->redirectCreateWithError($validationError, $formData);
        }

        $validationError = $this->validateTimeRange($formData);
        if ($validationError !== null) {
            $this->redirectCreateWithError($validationError, $formData);
        }

        if (!$this->reservationStartsInFuture($formData)) {
            $this->redirectCreateWithError('Jam mulai harus berada di waktu mendatang.', $formData);
        }

        $created = Reservation::createIfAvailable([
            'room_id' => (int) $formData['room_id'],
            'user_id' => $this->currentUserId(),
            'customer_name' => $formData['customer_name'],
            'phone_number' => $formData['phone_number'],
            'institution' => $formData['institution'],
            'reservation_date' => $formData['reservation_date'],
            'start_time' => $formData['start_time'] . ':00',
            'end_time' => $formData['end_time'] . ':00',
        ]);

        if (!$created) {
            $this->redirectCreateWithError(
                'Ruangan tidak tersedia pada jadwal tersebut atau jadwalnya bentrok.',
                $formData
            );
        }

        $_SESSION['reservation_success'] = 'Reservasi berhasil disimpan.';
        header('Location: index.php?page=reservations');
        exit;
    }

    public function edit(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        $reservationId = $this->getReservationId();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: index.php?page=reservations&edit=' . $reservationId);
            exit;
        }

        $reservation = Reservation::getById($reservationId);

        if ($reservation === false) {
            http_response_code(404);
            exit('Reservation not found');
        }
        $this->ensureReservationIsEditable($reservation);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $formData = $this->getEditFormData();
            $this->verifyCsrfToken($formData);

            $validationError = $this->validateReservationFields($formData);
            if ($validationError !== null) {
                $this->redirectEditWithError($reservationId, $validationError, $formData);
            }
            if (!in_array($formData['payment_status'], ['unpaid', 'paid'], true)) {
                $this->redirectEditWithError($reservationId, 'Status pembayaran tidak valid.', $formData);
            }

            $scheduleChanged = (int) $formData['room_id'] !== (int) $reservation['room_id']
                || $formData['reservation_date'] !== $reservation['reservation_date']
                || $formData['start_time'] !== substr($reservation['start_time'], 0, 5)
                || $formData['end_time'] !== substr($reservation['end_time'], 0, 5);

            if ($scheduleChanged) {
                $validationError = $this->validateTimeRange($formData);
                if ($validationError !== null) {
                    $this->redirectEditWithError($reservationId, $validationError, $formData);
                }

                if (!$this->reservationStartsInFuture($formData)) {
                    $this->redirectEditWithError($reservationId, 'Jam mulai harus berada di waktu mendatang.', $formData);
                }
            }

            $updated = Reservation::updateIfAvailable(
                $reservationId,
                [
                    'room_id' => $scheduleChanged ? (int) $formData['room_id'] : (int) $reservation['room_id'],
                    'customer_name' => $formData['customer_name'],
                    'phone_number' => $formData['phone_number'],
                    'institution' => $formData['institution'],
                    'reservation_date' => $scheduleChanged ? $formData['reservation_date'] : $reservation['reservation_date'],
                    'start_time' => $scheduleChanged ? $formData['start_time'] . ':00' : $reservation['start_time'],
                    'end_time' => $scheduleChanged ? $formData['end_time'] . ':00' : $reservation['end_time'],
                    'payment_status' => $formData['payment_status'],
                ],
                $this->currentUserId(),
                $scheduleChanged
            );

            if (!$updated) {
                $currentReservation = Reservation::getById($reservationId);
                if ($currentReservation !== false) {
                    $this->ensureReservationIsEditable($currentReservation);
                }

                $this->redirectEditWithError(
                    $reservationId,
                    'Ruangan tidak tersedia pada jadwal tersebut atau jadwalnya bentrok.',
                    $formData
                );
            }

            $_SESSION['reservation_success'] = 'Reservasi berhasil diperbarui.';
            header('Location: index.php?page=reservations');
            exit;
        }
    }

    public function cancel(): void
    {
        Auth::requireRole('manager', 'resepsionis');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        $reservationId = $this->getReservationId();
        $this->verifyCsrfToken([]);

        if (!Reservation::cancel($reservationId)) {
            $_SESSION['reservation_edit_error'] = 'Hanya reservasi yang masih dipesan yang dapat dibatalkan.';
            header('Location: index.php?page=reservations&edit=' . $reservationId);
            exit;
        }

        $_SESSION['reservation_success'] = 'Reservasi berhasil dibatalkan.';
        header('Location: index.php?page=reservations');
        exit;
    }

    private function validateReservationFields(array $formData): ?string
    {
        if ($formData['room_id'] === '' || !ctype_digit($formData['room_id']) || (int) $formData['room_id'] < 1) {
            return 'Pilih ruangan yang tersedia.';
        }
        if ($formData['customer_name'] === '' || strlen($formData['customer_name']) > 100) {
            return 'Nama pemesan wajib diisi dan maksimal 100 karakter.';
        }
        if ($formData['phone_number'] === '' || strlen($formData['phone_number']) > 20) {
            return 'Nomor HP wajib diisi dan maksimal 20 karakter.';
        }
        if (strlen($formData['institution']) > 100) {
            return 'Nama instansi maksimal 100 karakter.';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $formData['reservation_date']);
        if ($date === false || $date->format('Y-m-d') !== $formData['reservation_date']) {
            return 'Pilih tanggal reservasi yang valid.';
        }

        return null;
    }

    private function ensureReservationIsEditable(array $reservation): void
    {
        if ($reservation['status'] !== 'ordered') {
            http_response_code(409);
            exit('Reservasi yang selesai atau dibatalkan tidak dapat diubah.');
        }
    }

    private function validateTimeRange(array $formData): ?string
    {
        if (!preg_match('/^(?:0[8-9]|1\d|20):00$/D', $formData['start_time'])) {
            return 'Jam mulai harus antara 08:00 dan 20:00.';
        }
        if (!preg_match('/^(?:0[8-9]|1\d|2[01]):00$/D', $formData['end_time'])) {
            return 'Jam selesai harus antara 08:00 dan 21:00.';
        }
        if ($formData['end_time'] <= $formData['start_time']) {
            return 'Jam selesai harus setelah jam mulai.';
        }

        return null;
    }

    private function reservationStartsInFuture(array $formData): bool
    {
        $start = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $formData['reservation_date'] . ' ' . $formData['start_time']
        );

        return $start !== false && $start > new DateTimeImmutable();
    }

    private function currentUserId(): int
    {
        $userId = $_SESSION['user']['id'] ?? null;

        if (
            (!is_int($userId) && !is_string($userId))
            || !ctype_digit((string) $userId)
            || (int) $userId < 1
        ) {
            http_response_code(401);
            exit('Invalid user session');
        }

        return (int) $userId;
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

    private function getCreateFormData(): array
    {
        $formData = [];

        foreach (['room_id', 'customer_name', 'phone_number', 'institution', 'reservation_date', 'start_time', 'end_time'] as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->redirectCreateWithError('Data formulir tidak valid.', []);
            }

            $formData[$field] = trim($value);
        }

        return $formData;
    }

    private function getEditFormData(): array
    {
        $formData = [];

        foreach (['room_id', 'customer_name', 'phone_number', 'institution', 'reservation_date', 'start_time', 'end_time', 'payment_status'] as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->redirectEditWithError($this->getReservationId(), 'Data formulir tidak valid.', []);
            }

            $formData[$field] = trim($value);
        }

        return $formData;
    }

    private function redirectCreateWithError(string $message, array $formData): void
    {
        $_SESSION['reservation_form'] = $formData;
        $_SESSION['reservation_error'] = $message;
        header('Location: index.php?page=reservations&create=1');
        exit;
    }

    private function redirectEditWithError(int $reservationId, string $message, array $formData): void
    {
        $_SESSION['reservation_edit_form'] = $formData;
        $_SESSION['reservation_edit_error'] = $message;
        header('Location: index.php?page=reservations&edit=' . $reservationId);
        exit;
    }

    private function getReservationId(): int
    {
        $reservationId = $_GET['id'] ?? '';

        if (!is_string($reservationId) || !ctype_digit($reservationId) || (int) $reservationId < 1) {
            http_response_code(400);
            exit('Invalid reservation ID');
        }

        return (int) $reservationId;
    }

    private function verifyCsrfToken(array $formData): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectEditWithError(
                $this->getReservationId(),
                'Sesi formulir tidak valid. Silakan coba lagi.',
                $formData
            );
        }
    }
}
