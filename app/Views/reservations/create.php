<dialog
    class="reservation-modal"
    data-reservation-modal="create"
    data-open="<?= $viewData['createModalOpen'] ? 'true' : 'false' ?>"
    aria-labelledby="reservation-modal-title"
>
    <div class="reservation-modal-header">
        <div>
            <h2 id="reservation-modal-title">Reservasi baru</h2>
            <p>Lengkapi detail pemesan dan jadwal ruangan.</p>
        </div>
        <button class="reservation-modal-close" type="button" data-reservation-close aria-label="Tutup">×</button>
    </div>

    <form class="reservation-modal-form" action="index.php?page=reservation-create" method="post" data-reservation-form>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($viewData['csrfToken'], ENT_QUOTES, 'UTF-8') ?>">

        <?php if ($viewData['createError'] !== null): ?>
            <p class="reservation-form-error" role="alert">
                <?= htmlspecialchars($viewData['createError'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($rooms === []): ?>
            <p class="reservation-form-error" role="alert">Belum ada ruangan aktif untuk dipesan.</p>
        <?php endif; ?>

        <div class="reservation-form-grid">
            <label class="reservation-form-field reservation-form-field-wide">
                <span class="reservation-field-label">Ruangan <span>*</span></span>
                <select id="create-room-id" name="room_id" required data-reservation-room>
                    <option value="">Pilih ruangan</option>
                    <?php foreach ($rooms as $room): ?>
                        <option
                            value="<?= (int) $room['id'] ?>"
                            data-rate="<?= htmlspecialchars((string) $room['rate_per_hour'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= (string) ($createForm['room_id'] ?? '') === (string) $room['id'] ? 'selected' : '' ?>
                        ><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?> · Rp <?= number_format($room['rate_per_hour'], 0, ',', '.') ?>/jam</option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Nama pemesan <span>*</span></span>
                <input
                    type="text"
                    name="customer_name"
                    maxlength="100"
                    placeholder="Nama lengkap"
                    value="<?= htmlspecialchars($createForm['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Nomor HP <span>*</span></span>
                <input
                    type="tel"
                    name="phone_number"
                    maxlength="20"
                    placeholder="08xxxxxxxxxx"
                    value="<?= htmlspecialchars($createForm['phone_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </label>

            <label class="reservation-form-field reservation-form-field-wide">
                <span class="reservation-field-label">Instansi</span>
                <input
                    type="text"
                    name="institution"
                    maxlength="100"
                    placeholder="Nama perusahaan / komunitas"
                    value="<?= htmlspecialchars($createForm['institution'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Tanggal <span>*</span></span>
                <input
                    type="date"
                    name="reservation_date"
                    min="<?= date('Y-m-d') ?>"
                    value="<?= htmlspecialchars($createForm['reservation_date'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                    data-reservation-date
                    required
                >
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Jam mulai <span>*</span></span>
                <select name="start_time" required data-reservation-start>
                    <option value="">Pilih jam mulai</option>
                    <?php foreach (range(8, 20) as $hour): ?>
                        <?php $time = sprintf('%02d:00', $hour); ?>
                        <option value="<?= $time ?>" <?= ($createForm['start_time'] ?? '09:00') === $time ? 'selected' : '' ?>><?= $time ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="reservation-form-field">
                <span class="reservation-field-label">Jam selesai <span>*</span></span>
                <select name="end_time" required data-reservation-end>
                    <?php foreach (range(9, 21) as $hour): ?>
                        <?php $time = sprintf('%02d:00', $hour); ?>
                        <option value="<?= $time ?>" <?= ($createForm['end_time'] ?? '10:00') === $time ? 'selected' : '' ?>><?= $time ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="reservation-total-estimate">
            <span>Estimasi total biaya</span>
            <strong data-reservation-total>Rp 0</strong>
        </div>

        <div class="reservation-modal-actions">
            <button class="reservation-cancel-button" type="button" data-reservation-close>Batal</button>
            <button class="reservation-save-button" type="submit" <?= $rooms === [] ? 'disabled' : '' ?>>Simpan reservasi</button>
        </div>
    </form>
</dialog>
