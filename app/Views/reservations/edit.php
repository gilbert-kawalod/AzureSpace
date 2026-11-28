<?php
$reservation = $viewData['editReservation'];
$editForm = array_merge(
    [
        'room_id' => (string) $reservation['room_id'],
        'customer_name' => $reservation['customer_name'],
        'phone_number' => $reservation['phone_number'],
        'institution' => $reservation['institution'] ?? '',
        'reservation_date' => $reservation['reservation_date'],
        'start_time' => substr($reservation['start_time'], 0, 5),
        'end_time' => substr($reservation['end_time'], 0, 5),
        'payment_status' => $reservation['payment_status'],
    ],
    $viewData['editForm']
);

$startOptions = range(8, 20);
$currentStartHour = (int) substr($reservation['start_time'], 0, 2);
if ($currentStartHour < 8 || $currentStartHour > 20) {
    $startOptions[] = $currentStartHour;
    sort($startOptions);
}

$endOptions = range(9, 21);
$currentEndHour = (int) substr($reservation['end_time'], 0, 2);
if ($currentEndHour < 9 || $currentEndHour > 21) {
    $endOptions[] = $currentEndHour;
    sort($endOptions);
}

$statusLabels = [
    'ordered' => 'Dipesan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
$paymentLabels = [
    'paid' => 'Lunas',
    'unpaid' => 'Belum bayar',
];
?>
<dialog
    class="reservation-modal reservation-edit-modal"
    data-reservation-modal="edit"
    data-open="true"
    aria-labelledby="reservation-edit-title"
>
    <div class="reservation-modal-header">
        <div>
            <h2 id="reservation-edit-title">Edit reservasi</h2>
            <p>Perbarui detail pemesan, jadwal, atau pembayaran.</p>
        </div>
        <div class="reservation-edit-header-actions">
            <span class="reservation-current-status">
                <?= htmlspecialchars($statusLabels[$reservation['status']] ?? $reservation['status'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <button class="reservation-modal-close" type="button" data-reservation-close aria-label="Tutup">×</button>
        </div>
    </div>

    <?php if ($viewData['editError'] !== null): ?>
        <p class="reservation-form-error reservation-edit-error" role="alert">
            <?= htmlspecialchars($viewData['editError'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if ($reservation['status'] === 'ordered'): ?>
        <form
            id="reservation-cancel-form-<?= (int) $reservation['id'] ?>"
            class="visually-hidden"
            action="index.php?page=reservation-cancel&amp;id=<?= (int) $reservation['id'] ?>"
            method="post"
            data-reservation-cancel
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($viewData['csrfToken'], ENT_QUOTES, 'UTF-8') ?>">
        </form>
    <?php endif; ?>

    <form class="reservation-modal-form" action="index.php?page=reservation-edit&amp;id=<?= (int) $reservation['id'] ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($viewData['csrfToken'], ENT_QUOTES, 'UTF-8') ?>">

        <div class="reservation-form-grid">
            <label class="reservation-form-field reservation-form-field-wide">
                <span class="reservation-field-label">Ruangan <span>*</span></span>
                <select name="room_id" required>
                    <?php foreach ($viewData['editRooms'] as $room): ?>
                        <option
                            value="<?= (int) $room['id'] ?>"
                            <?= (string) $editForm['room_id'] === (string) $room['id'] ? 'selected' : '' ?>
                        ><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?> · Rp <?= number_format((float) $room['rate_per_hour'], 0, ',', '.') ?>/jam</option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Nama pemesan <span>*</span></span>
                <input type="text" name="customer_name" maxlength="100" value="<?= htmlspecialchars($editForm['customer_name'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Nomor HP <span>*</span></span>
                <input type="tel" name="phone_number" maxlength="20" value="<?= htmlspecialchars($editForm['phone_number'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label class="reservation-form-field reservation-form-field-wide">
                <span class="reservation-field-label">Instansi</span>
                <input type="text" name="institution" maxlength="100" value="<?= htmlspecialchars($editForm['institution'], ENT_QUOTES, 'UTF-8') ?>">
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Tanggal <span>*</span></span>
                <input type="date" name="reservation_date" value="<?= htmlspecialchars($editForm['reservation_date'], ENT_QUOTES, 'UTF-8') ?>" required>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Jam mulai <span>*</span></span>
                <select name="start_time" required>
                    <?php foreach ($startOptions as $hour): ?>
                        <?php $time = sprintf('%02d:00', $hour); ?>
                        <option value="<?= $time ?>" <?= $editForm['start_time'] === $time ? 'selected' : '' ?>><?= $time ?></option>
                    <?php endforeach; ?>
                    <?php if (!in_array($editForm['start_time'], array_map(static fn (int $hour): string => sprintf('%02d:00', $hour), $startOptions), true)): ?>
                        <option value="<?= htmlspecialchars($editForm['start_time'], ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($editForm['start_time'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endif; ?>
                </select>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Jam selesai <span>*</span></span>
                <select name="end_time" required>
                    <?php foreach ($endOptions as $hour): ?>
                        <?php $time = sprintf('%02d:00', $hour); ?>
                        <option value="<?= $time ?>" <?= $editForm['end_time'] === $time ? 'selected' : '' ?>><?= $time ?></option>
                    <?php endforeach; ?>
                    <?php if (!in_array($editForm['end_time'], array_map(static fn (int $hour): string => sprintf('%02d:00', $hour), $endOptions), true)): ?>
                        <option value="<?= htmlspecialchars($editForm['end_time'], ENT_QUOTES, 'UTF-8') ?>" selected><?= htmlspecialchars($editForm['end_time'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endif; ?>
                </select>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Status pembayaran <span>*</span></span>
                <select name="payment_status" required>
                    <?php foreach ($paymentLabels as $status => $label): ?>
                        <option value="<?= $status ?>" <?= $editForm['payment_status'] === $status ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="reservation-total-estimate">
            <span>Total saat ini</span>
            <strong>Rp <?= number_format((float) $reservation['total'], 0, ',', '.') ?></strong>
        </div>

        <div class="reservation-modal-actions">
            <?php if ($reservation['status'] === 'ordered'): ?>
                <button
                    class="reservation-delete-button"
                    type="submit"
                    form="reservation-cancel-form-<?= (int) $reservation['id'] ?>"
                >Batalkan reservasi</button>
            <?php endif; ?>
            <button class="reservation-save-button" type="submit">Simpan perubahan</button>
            
        </div>
    </form>

    
</dialog>
