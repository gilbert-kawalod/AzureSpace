<?php

class SettingsController extends BaseController
{
    public function index(): void
    {
        Auth::requireRole('manager');

        $modal = $_GET['modal'] ?? '';
        $requestedId = $_GET['id'] ?? '';
        if (!is_string($modal) || !is_string($requestedId)) {
            http_response_code(400);
            exit('Invalid settings modal');
        }

        $validModals = ['', 'room-create', 'room-edit', 'staff-create', 'staff-edit'];
        if (!in_array($modal, $validModals, true)) {
            http_response_code(400);
            exit('Invalid settings modal');
        }

        $modalId = null;
        if (in_array($modal, ['room-edit', 'staff-edit'], true)) {
            if (!ctype_digit($requestedId) || (int) $requestedId < 1) {
                http_response_code(400);
                exit('Invalid settings ID');
            }

            $modalId = (int) $requestedId;
        } elseif ($requestedId !== '') {
            http_response_code(400);
            exit('Invalid settings ID');
        }

        $editRoom = null;
        $editStaff = null;
        if ($modal === 'room-edit') {
            $editRoom = Settings::getRoomById($modalId);
            if ($editRoom === false) {
                http_response_code(404);
                exit('Room not found');
            }
        } elseif ($modal === 'staff-edit') {
            $editStaff = Settings::getStaffById($modalId);
            if ($editStaff === false) {
                http_response_code(404);
                exit('Staff member not found');
            }
        }

        $notice = $_SESSION['settings_notice'] ?? null;
        $formData = $_SESSION['settings_form'] ?? [];
        $formModal = $_SESSION['settings_form_modal'] ?? '';
        unset($_SESSION['settings_notice'], $_SESSION['settings_form'], $_SESSION['settings_form_modal']);

        if (
            !is_array($notice)
            || !is_string($notice['message'] ?? null)
            || !in_array($notice['type'] ?? null, ['success', 'error'], true)
        ) {
            $notice = null;
        }
        if (!is_array($formData)) {
            $formData = [];
        }
        if (!is_string($formModal)) {
            $formModal = '';
        }

        $this->renderWorkspace(
            'settings',
            'Pengaturan',
            'settings/index.php',
            [
                'rooms' => Settings::getRooms(),
                'staff' => Settings::getStaff(),
                'csrfToken' => Csrf::token(),
                'modal' => $modal,
                'modalId' => $modalId,
                'editRoom' => $editRoom,
                'editStaff' => $editStaff,
                'notice' => $notice,
                'formData' => $formData,
                'formModal' => $formModal,
            ]
        );
    }

    public function saveRoom(): void
    {
        $this->authorizePost();

        $roomId = $this->getPostedId();
        $modal = $roomId === null ? 'room-create' : 'room-edit';
        $formData = [
            'room_name' => $this->readPostString('room_name'),
            'capacity' => $this->readPostString('capacity'),
            'rate_per_hour' => $this->readPostString('rate_per_hour'),
            'id' => $roomId === null ? '' : (string) $roomId,
        ];

        $roomName = $formData['room_name'];
        $capacity = filter_var($formData['capacity'], FILTER_VALIDATE_INT);
        $ratePerHour = $formData['rate_per_hour'];

        if ($roomName === '' || strlen($roomName) > 100) {
            $this->redirectWithNotice('Nama ruangan wajib diisi dan maksimal 100 karakter.', 'error', $modal, $roomId, $formData);
        }
        if ($capacity === false || $capacity < 1) {
            $this->redirectWithNotice('Kapasitas harus berupa angka lebih dari 0.', 'error', $modal, $roomId, $formData);
        }
        if (
            !preg_match('/^\d+(?:\.\d{1,2})?$/D', $ratePerHour)
            || (float) $ratePerHour <= 0
            || (float) $ratePerHour > 9999999999.99
        ) {
            $this->redirectWithNotice('Tarif harus berupa angka positif dengan maksimal 2 angka desimal.', 'error', $modal, $roomId, $formData);
        }
        if ($roomId !== null && Settings::getRoomById($roomId) === false) {
            $this->redirectWithNotice('Ruangan tidak ditemukan.', 'error');
        }
        if (Settings::roomNameExists($roomName, $roomId)) {
            $this->redirectWithNotice('Nama ruangan sudah digunakan.', 'error', $modal, $roomId, $formData);
        }
        if (!Settings::saveRoom($roomId, $roomName, $capacity, (float) $ratePerHour)) {
            $this->redirectWithNotice('Ruangan gagal disimpan.', 'error', $modal, $roomId, $formData);
        }

        $this->redirectWithNotice(
            $roomId === null ? 'Ruangan berhasil ditambahkan.' : 'Ruangan berhasil diperbarui.',
            'success'
        );
    }

    public function deleteRoom(): void
    {
        $this->authorizePost();
        $roomId = $this->getPostedId();

        if ($roomId === null) {
            http_response_code(400);
            exit('Invalid room ID');
        }
        if (Settings::getRoomById($roomId) === false) {
            $this->redirectWithNotice('Ruangan tidak ditemukan.', 'error');
        }
        if (Settings::roomHasReservations($roomId)) {
            $this->redirectWithNotice(
                'Ruangan tidak dapat dihapus karena masih terhubung dengan reservasi.',
                'error'
            );
        }
        if (!Settings::deleteRoomIfUnused($roomId)) {
            $this->redirectWithNotice(
                'Ruangan tidak dapat dihapus karena masih memiliki reservasi.',
                'error'
            );
        }

        $this->redirectWithNotice('Ruangan berhasil dihapus.', 'success');
    }

    public function saveStaff(): void
    {
        $this->authorizePost();

        $staffId = $this->getPostedId();
        $modal = $staffId === null ? 'staff-create' : 'staff-edit';
        $formData = [
            'name' => $this->readPostString('name'),
            'email' => $this->readPostString('email'),
            'role' => $this->readPostString('role'),
            'status' => $staffId === null ? '1' : $this->readPostString('status'),
            'id' => $staffId === null ? '' : (string) $staffId,
        ];
        $name = $formData['name'];
        $username = $formData['email'];
        $role = $formData['role'];
        $status = $formData['status'] === '1' ? 1 : 0;

        if ($name === '' || strlen($name) > 100) {
            $this->redirectWithNotice('Nama lengkap wajib diisi dan maksimal 100 karakter.', 'error', $modal, $staffId, $formData);
        }
        if (
            $username === ''
            || strlen($username) > 50
            || (str_contains($username, '@') && filter_var($username, FILTER_VALIDATE_EMAIL) === false)
        ) {
            $this->redirectWithNotice('Email atau username tidak valid.', 'error', $modal, $staffId, $formData);
        }
        if (!in_array($role, ['manager', 'resepsionis'], true)) {
            $this->redirectWithNotice('Peran akun tidak valid.', 'error', $modal, $staffId, $formData);
        }
        if ($staffId !== null && !in_array($formData['status'], ['0', '1'], true)) {
            $this->redirectWithNotice('Status akun tidak valid.', 'error', $modal, $staffId, $formData);
        }
        if ($staffId !== null && Settings::getStaffById($staffId) === false) {
            $this->redirectWithNotice('Akun staf tidak ditemukan.', 'error');
        }
        if (Settings::usernameExists($username, $staffId)) {
            $this->redirectWithNotice('Email atau username sudah digunakan.', 'error', $modal, $staffId, $formData);
        }

        $currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($staffId === $currentUserId && ($role !== 'manager' || $status !== 1)) {
            $this->redirectWithNotice(
                'Akun yang sedang digunakan harus tetap aktif dengan peran Manager.',
                'error',
                $modal,
                $staffId,
                $formData
            );
        }

        if ($staffId === null) {
            $password = $this->readPostString('password', false);
            if (strlen($password) < 8 || strlen($password) > 72) {
                $this->redirectWithNotice(
                    'Password wajib diisi dengan panjang 8 sampai 72 karakter.',
                    'error',
                    $modal,
                    null,
                    $formData
                );
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if (!is_string($passwordHash)) {
                $this->redirectWithNotice('Password gagal diproses.', 'error', $modal, null, $formData);
            }
            if (!Settings::createStaff($name, $username, $passwordHash, $role)) {
                $this->redirectWithNotice('Akun staf gagal ditambahkan.', 'error', $modal, null, $formData);
            }
        } else {
            if (!Settings::updateStaff($staffId, $name, $username, $role, $status)) {
                $this->redirectWithNotice('Akun staf gagal diperbarui.', 'error', $modal, $staffId, $formData);
            }
            if ($staffId === $currentUserId) {
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['role'] = $role;
            }
        }

        $this->redirectWithNotice(
            $staffId === null ? 'Akun staf berhasil ditambahkan.' : 'Akun staf berhasil diperbarui.',
            'success'
        );
    }

    private function authorizePost(): void
    {
        Auth::requireRole('manager');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }
    }

    private function getPostedId(): ?int
    {
        $value = $_POST['id'] ?? '';
        if (!is_string($value) || ($value !== '' && (!ctype_digit($value) || (int) $value < 1))) {
            http_response_code(400);
            exit('Invalid settings ID');
        }

        return $value === '' ? null : (int) $value;
    }

    private function readPostString(string $field, bool $trim = true): string
    {
        $value = $_POST[$field] ?? '';
        if (!is_string($value)) {
            http_response_code(400);
            exit('Invalid form data');
        }

        return $trim ? trim($value) : $value;
    }

    private function redirectWithNotice(
        string $message,
        string $type,
        string $modal = '',
        ?int $id = null,
        array $formData = []
    ): never {
        $_SESSION['settings_notice'] = [
            'message' => $message,
            'type' => $type,
        ];

        if ($formData !== []) {
            $_SESSION['settings_form'] = $formData;
            $_SESSION['settings_form_modal'] = $modal;
        } else {
            unset($_SESSION['settings_form'], $_SESSION['settings_form_modal']);
        }

        $query = ['page' => 'settings'];
        if ($modal !== '') {
            $query['modal'] = $modal;
        }
        if ($id !== null) {
            $query['id'] = $id;
        }

        header('Location: index.php?' . http_build_query($query));
        exit;
    }
}
