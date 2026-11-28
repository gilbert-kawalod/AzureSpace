<?php
$rooms = $viewData['rooms'];
$staff = $viewData['staff'];
$modal = $viewData['modal'];
$notice = $viewData['notice'];
$formData = $viewData['formData'];
$formModal = $viewData['formModal'];
$csrfToken = $viewData['csrfToken'];
$roomCreateForm = array_merge(
    ['room_name' => '', 'capacity' => '', 'rate_per_hour' => ''],
    $formModal === 'room-create' ? $formData : []
);
$staffCreateForm = array_merge(
    ['name' => '', 'email' => '', 'role' => 'resepsionis'],
    $formModal === 'staff-create' ? $formData : []
);
$roomEditForm = $viewData['editRoom'] === null
    ? []
    : array_merge(
        $viewData['editRoom'],
        $formModal === 'room-edit' ? $formData : []
    );
$staffEditForm = $viewData['editStaff'] === null
    ? []
    : array_merge(
        [
            'id' => $viewData['editStaff']['id'],
            'name' => $viewData['editStaff']['name'],
            'email' => $viewData['editStaff']['username'],
            'role' => $viewData['editStaff']['role'],
            'status' => (string) $viewData['editStaff']['status'],
        ],
        $formModal === 'staff-edit' ? $formData : []
    );
$roleLabels = [
    'resepsionis' => 'Resepsionis',
    'manager' => 'Manager',
];
$showTopNotice = $notice !== null
    && !($notice['type'] === 'error' && $modal !== '');
$noticeForModal = $notice !== null && $notice['type'] === 'error'
    ? $notice['message']
    : null;
?>
<div class="settings-page">
    <?php if ($showTopNotice): ?>
        <p class="settings-notice settings-notice-<?= htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8') ?>" role="<?= $notice['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= htmlspecialchars($notice['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <div class="settings-grid">
        <section class="settings-panel" aria-labelledby="settings-rooms-title">
            <header class="settings-panel-heading">
                <div>
                    <h2 id="settings-rooms-title">Ruangan &amp; tarif</h2>
                    <p>Perbarui fasilitas dan harga per jam.</p>
                </div>
                <button class="reservation-create-button" type="button" data-settings-open="room-create" aria-haspopup="dialog">+ Tambah</button>
            </header>

            <?php if ($rooms === []): ?>
                <p class="settings-empty">Belum ada ruangan.</p>
            <?php else: ?>
                <div class="settings-list">
                    <?php foreach ($rooms as $room): ?>
                        <?php $roomHasReservations = $room['reservation_count'] > 0; ?>
                        <article class="settings-list-item">
                            <div class="settings-item-copy">
                                <strong><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= $room['capacity'] ?> orang · Rp <?= number_format($room['rate_per_hour'], 0, ',', '.') ?>/jam</span>
                            </div>
                            <div class="settings-item-actions">
                                <a class="reservation-edit-button" href="index.php?page=settings&amp;modal=room-edit&amp;id=<?= $room['id'] ?>">Ubah</a>
                                <form action="index.php?page=settings-room-delete" method="post" data-settings-delete>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= $room['id'] ?>">
                                    <button
                                        class="reservation-delete-button settings-delete-button"
                                        type="submit"
                                        <?= $roomHasReservations ? 'disabled title="Ruangan masih memiliki reservasi terkait"' : '' ?>
                                    >Hapus</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="settings-panel" aria-labelledby="settings-staff-title">
            <header class="settings-panel-heading">
                <div>
                    <h2 id="settings-staff-title">Akun staf</h2>
                    <p>Daftar pengguna yang dapat mengakses sistem.</p>
                </div>
                <button class="reservation-create-button" type="button" data-settings-open="staff-create" aria-haspopup="dialog">+ Tambah</button>
            </header>

            <?php if ($staff === []): ?>
                <p class="settings-empty">Belum ada akun staf.</p>
            <?php else: ?>
                <div class="settings-list">
                    <?php foreach ($staff as $member): ?>
                        <?php
                        $memberLabel = $member['name'] . ($member['status'] === 1 ? '' : ' (Nonaktif)');
                        ?>
                        <article class="settings-list-item">
                            <div class="settings-item-copy">
                                <strong><?= htmlspecialchars($memberLabel, ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($member['username'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($roleLabels[$member['role']] ?? $member['role'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="settings-item-actions">
                                <a class="reservation-edit-button" href="index.php?page=settings&amp;modal=staff-edit&amp;id=<?= $member['id'] ?>">Ubah</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <dialog
        class="reservation-modal settings-modal"
        data-settings-modal="room-create"
        data-open="<?= $modal === 'room-create' ? 'true' : 'false' ?>"
        aria-labelledby="room-create-title"
    >
        <div class="reservation-modal-header">
            <div>
                <h2 id="room-create-title">Tambah ruangan</h2>
                <p>Atur nama, kapasitas, dan tarif ruangan.</p>
            </div>
            <button class="reservation-modal-close" type="button" data-settings-close aria-label="Tutup">×</button>
        </div>
        <form class="reservation-modal-form" action="index.php?page=settings-room-save" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($modal === 'room-create' && $noticeForModal !== null): ?>
                <p class="reservation-form-error" role="alert"><?= htmlspecialchars($noticeForModal, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <div class="reservation-form-grid">
                <label class="reservation-form-field reservation-form-field-wide">
                    <span class="reservation-field-label">Nama ruangan <span>*</span></span>
                    <input type="text" name="room_name" maxlength="100" value="<?= htmlspecialchars((string) $roomCreateForm['room_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label class="reservation-form-field">
                    <span class="reservation-field-label">Kapasitas orang <span>*</span></span>
                    <input type="number" name="capacity" min="1" step="1" value="<?= htmlspecialchars((string) $roomCreateForm['capacity'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label class="reservation-form-field">
                    <span class="reservation-field-label">Tarif per jam (Rp) <span>*</span></span>
                    <input type="number" name="rate_per_hour" min="0.01" step="0.01" value="<?= htmlspecialchars((string) $roomCreateForm['rate_per_hour'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
            </div>
            <div class="reservation-modal-actions">
                <button class="reservation-cancel-button" type="button" data-settings-close>Batal</button>
                <button class="reservation-save-button" type="submit">Simpan ruangan</button>
            </div>
        </form>
    </dialog>

    <?php if ($roomEditForm !== []): ?>
        <dialog
            class="reservation-modal settings-modal"
            data-settings-modal="room-edit"
            data-open="<?= $modal === 'room-edit' ? 'true' : 'false' ?>"
            aria-labelledby="room-edit-title"
        >
            <div class="reservation-modal-header">
                <div>
                    <h2 id="room-edit-title">Ubah ruangan</h2>
                    <p>Atur nama, kapasitas, dan tarif ruangan.</p>
                </div>
                <button class="reservation-modal-close" type="button" data-settings-close aria-label="Tutup">×</button>
            </div>
            <form class="reservation-modal-form" action="index.php?page=settings-room-save" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= (int) $roomEditForm['id'] ?>">
                <?php if ($modal === 'room-edit' && $noticeForModal !== null): ?>
                    <p class="reservation-form-error" role="alert"><?= htmlspecialchars($noticeForModal, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <div class="reservation-form-grid">
                    <label class="reservation-form-field reservation-form-field-wide">
                        <span class="reservation-field-label">Nama ruangan <span>*</span></span>
                        <input type="text" name="room_name" maxlength="100" value="<?= htmlspecialchars((string) $roomEditForm['room_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <label class="reservation-form-field">
                        <span class="reservation-field-label">Kapasitas orang <span>*</span></span>
                        <input type="number" name="capacity" min="1" step="1" value="<?= htmlspecialchars((string) $roomEditForm['capacity'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <label class="reservation-form-field">
                        <span class="reservation-field-label">Tarif per jam (Rp) <span>*</span></span>
                        <input type="number" name="rate_per_hour" min="0.01" step="0.01" value="<?= htmlspecialchars((string) $roomEditForm['rate_per_hour'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                </div>
                <div class="reservation-modal-actions">
                    <button class="reservation-cancel-button" type="button" data-settings-close>Batal</button>
                    <button class="reservation-save-button" type="submit">Simpan ruangan</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>

    <dialog
        class="reservation-modal settings-modal"
        data-settings-modal="staff-create"
        data-open="<?= $modal === 'staff-create' ? 'true' : 'false' ?>"
        aria-labelledby="staff-create-title"
    >
        <div class="reservation-modal-header">
            <div>
                <h2 id="staff-create-title">Tambah akun staf</h2>
                <p>Atur informasi dan hak akses staf.</p>
            </div>
            <button class="reservation-modal-close" type="button" data-settings-close aria-label="Tutup">×</button>
        </div>
        <form class="reservation-modal-form" action="index.php?page=settings-staff-save" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($modal === 'staff-create' && $noticeForModal !== null): ?>
                <p class="reservation-form-error" role="alert"><?= htmlspecialchars($noticeForModal, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <div class="reservation-form-grid">
                <label class="reservation-form-field reservation-form-field-wide">
                    <span class="reservation-field-label">Nama lengkap <span>*</span></span>
                    <input type="text" name="name" maxlength="100" value="<?= htmlspecialchars((string) $staffCreateForm['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label class="reservation-form-field reservation-form-field-wide">
                    <span class="reservation-field-label">Email / username <span>*</span></span>
                    <input type="text" name="email" maxlength="50" autocomplete="username" value="<?= htmlspecialchars((string) $staffCreateForm['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label class="reservation-form-field">
                    <span class="reservation-field-label">Peran <span>*</span></span>
                    <select name="role" required>
                        <?php foreach ($roleLabels as $role => $label): ?>
                            <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $staffCreateForm['role'] === $role ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="reservation-form-field">
                    <span class="reservation-field-label">Password <span>*</span></span>
                    <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                </label>
            </div>
            <div class="reservation-modal-actions">
                <button class="reservation-cancel-button" type="button" data-settings-close>Batal</button>
                <button class="reservation-save-button" type="submit">Simpan akun</button>
            </div>
        </form>
    </dialog>

    <?php if ($staffEditForm !== []): ?>
        <dialog
            class="reservation-modal settings-modal"
            data-settings-modal="staff-edit"
            data-open="<?= $modal === 'staff-edit' ? 'true' : 'false' ?>"
            aria-labelledby="staff-edit-title"
        >
            <div class="reservation-modal-header">
                <div>
                    <h2 id="staff-edit-title">Ubah akun staf</h2>
                    <p>Atur informasi dan hak akses staf.</p>
                </div>
                <button class="reservation-modal-close" type="button" data-settings-close aria-label="Tutup">×</button>
            </div>
            <form class="reservation-modal-form" action="index.php?page=settings-staff-save" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= (int) $staffEditForm['id'] ?>">
                <?php if ($modal === 'staff-edit' && $noticeForModal !== null): ?>
                    <p class="reservation-form-error" role="alert"><?= htmlspecialchars($noticeForModal, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <div class="reservation-form-grid">
                    <label class="reservation-form-field reservation-form-field-wide">
                        <span class="reservation-field-label">Nama lengkap <span>*</span></span>
                        <input type="text" name="name" maxlength="100" value="<?= htmlspecialchars((string) $staffEditForm['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <label class="reservation-form-field reservation-form-field-wide">
                        <span class="reservation-field-label">Email / username <span>*</span></span>
                        <input type="text" name="email" maxlength="50" autocomplete="username" value="<?= htmlspecialchars((string) $staffEditForm['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <label class="reservation-form-field">
                        <span class="reservation-field-label">Peran <span>*</span></span>
                        <select name="role" required>
                            <?php foreach ($roleLabels as $role => $label): ?>
                                <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $staffEditForm['role'] === $role ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="reservation-form-field">
                        <span class="reservation-field-label">Status akun</span>
                        <select name="status" required>
                            <option value="1" <?= $staffEditForm['status'] === '1' ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= $staffEditForm['status'] === '0' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </label>
                </div>
                <div class="reservation-modal-actions">
                    <button class="reservation-cancel-button" type="button" data-settings-close>Batal</button>
                    <button class="reservation-save-button" type="submit">Simpan akun</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>
