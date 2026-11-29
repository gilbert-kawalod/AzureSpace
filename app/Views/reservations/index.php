<?php
$filters = $viewData['filters'];
$rooms = $viewData['rooms'];
$reservations = $viewData['reservations'];
$createForm = $viewData['createForm'];

$monthNames = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$formatDate = static function (string $date) use ($monthNames): string {
    $timestamp = strtotime($date);

    return date('d', $timestamp) . ' ' . $monthNames[(int) date('n', $timestamp)];
};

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
<section class="reservations-page">
    <div class="reservation-toolbar">
        <form class="reservation-filters" action="index.php" method="get">
            <input type="hidden" name="page" value="reservations">
            <input
                id="reservation-search"
                name="search"
                type="search"
                aria-label="Cari nama atau nomor telepon"
                placeholder="Cari nama atau nomor HP"
                value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                id="reservation-date"
                name="date"
                type="date"
                aria-label="Filter tanggal"
                value="<?= htmlspecialchars($filters['date'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <select id="reservation-room" name="room_id" aria-label="Filter ruangan">
                <option value="">Filter ruangan</option>
                <?php foreach ($rooms as $room): ?>
                    <option
                        value="<?= (int) $room['id'] ?>"
                        <?= (string) $filters['room_id'] === (string) $room['id'] ? 'selected' : '' ?>
                    ><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>

            <select id="reservation-status" name="status" aria-label="Filter status">
                <option value="">Filter status</option>
                <?php foreach ($statusLabels as $status => $label): ?>
                    <option
                        value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $filters['status'] === $status ? 'selected' : '' ?>
                    ><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>

            <button class="reservation-filter-button" type="submit">Filter</button>
        </form>

        <button
            class="reservation-create-button"
            type="button"
            data-reservation-open
            aria-haspopup="dialog"
        >Reservasi baru</button>
    </div>

    <?php if ($viewData['createSuccess'] !== null): ?>
        <p class="reservation-success" role="status">
            <?= htmlspecialchars($viewData['createSuccess'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if ($reservations === []): ?>
        <p class="reservation-empty">Tidak ada reservasi yang cocok dengan filter.</p>
    <?php else: ?>
        <div class="reservation-table-wrap">
            <table class="reservation-table">
                <thead>
                    <tr>
                        <th>Pemesan</th>
                        <th>Ruangan</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php
                        $status = $reservation['status'];
                        $paymentStatus = $reservation['payment_status'];
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($reservation['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="reservation-phone"><?= htmlspecialchars($reservation['phone_number'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><?= htmlspecialchars($reservation['room_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($formatDate($reservation['reservation_date']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(substr($reservation['start_time'], 0, 5) . '–' . substr($reservation['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>Rp <?= number_format((float) $reservation['total'], 0, ',', '.') ?></td>
                            <td>
                                <span>
                                    <?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($paymentLabels[$paymentStatus] ?? $paymentStatus, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($status === 'ordered'): ?>
                                    <a class="reservation-edit-button" href="index.php?page=reservations&amp;edit=<?= (int) $reservation['id'] ?>">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php require BASE_PATH . '/app/Views/reservations/create.php'; ?>
    <?php if ($viewData['editReservation'] !== null): ?>
        <?php require BASE_PATH . '/app/Views/reservations/edit.php'; ?>
    <?php endif; ?>
</section>
