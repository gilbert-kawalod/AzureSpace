<?php
$selectedDate = new DateTimeImmutable($viewData['selectedDate']);
$previousDate = $viewData['previousDate'];
$nextDate = $viewData['nextDate'];
$rooms = $viewData['rooms'];

$weekdayNames = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$selectedDateLabel = $weekdayNames[$selectedDate->format('l')]
    . ', ' . $selectedDate->format('d')
    . ' ' . $monthNames[(int) $selectedDate->format('n')]
    . ' ' . $selectedDate->format('Y');

$statusLabels = [
    'ordered' => 'Dipesan',
    'completed' => 'Selesai',
];
$paymentLabels = [
    'paid' => 'Lunas',
    'unpaid' => 'Belum lunas',
];
$hourLabels = range(8, 21);
?>
<section class="schedule-page">
    <div class="schedule-toolbar">
        <div class="schedule-date-navigation">
            <a class="schedule-arrow" href="index.php?page=schedule&amp;date=<?= htmlspecialchars($previousDate, ENT_QUOTES, 'UTF-8') ?>" aria-label="Hari sebelumnya">&larr;</a>
            <h2><?= htmlspecialchars($selectedDateLabel, ENT_QUOTES, 'UTF-8') ?></h2>
            <a class="schedule-arrow" href="index.php?page=schedule&amp;date=<?= htmlspecialchars($nextDate, ENT_QUOTES, 'UTF-8') ?>" aria-label="Hari berikutnya">&rarr;</a>
            <a class="schedule-today" href="index.php?page=schedule">Hari ini</a>
        </div>

        <form class="schedule-date-form" action="index.php" method="get">
            <input type="hidden" name="page" value="schedule">
            <label class="visually-hidden" for="schedule-date">Pilih tanggal jadwal</label>
            <input id="schedule-date" name="date" type="date" value="<?= htmlspecialchars($selectedDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Tampilkan</button>
        </form>
    </div>

    <?php if ($rooms === []): ?>
        <div class="schedule-empty-state">Belum ada ruangan aktif untuk ditampilkan.</div>
    <?php else: ?>
        <?php $roomCount = count($rooms); ?>
        <div class="schedule-board-scroll">
            <div class="schedule-board" style="--room-count: <?= $roomCount ?>; --board-min-width: <?= 76 + ($roomCount * 220) ?>px;">
                <div class="schedule-board-header">
                    <div class="schedule-time-heading">Waktu</div>
                    <div class="schedule-room-headings">
                        <?php foreach ($rooms as $room): ?>
                            <div class="schedule-room-heading">
                                <strong><?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= $room['capacity'] ?> orang</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="schedule-board-body">
                    <div class="schedule-time-axis" aria-hidden="true">
                        <?php foreach ($hourLabels as $hour): ?>
                            <span style="--time-position: <?= (($hour - 8) / 13) * 100 ?>%;"><?= sprintf('%02d:00', $hour) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="schedule-room-columns">
                        <?php foreach ($rooms as $room): ?>
                            <div class="schedule-room-column">
                                <?php foreach ($room['reservations'] as $reservation): ?>
                                    <?php
                                    $startMinutes = ((int) substr($reservation['start_time'], 0, 2) * 60)
                                        + (int) substr($reservation['start_time'], 3, 2);
                                    $endMinutes = ((int) substr($reservation['end_time'], 0, 2) * 60)
                                        + (int) substr($reservation['end_time'], 3, 2);
                                    $visibleStart = max($startMinutes, 8 * 60);
                                    $visibleEnd = min($endMinutes, 21 * 60);
                                    $eventTop = (($visibleStart - (8 * 60)) / (13 * 60)) * 100;
                                    $eventHeight = (($visibleEnd - $visibleStart) / (13 * 60)) * 100;
                                    $status = $reservation['status'];
                                    $paymentStatus = $reservation['payment_status'];
                                    ?>
                                    <?php if ($visibleEnd > $visibleStart): ?>
                                        <article
                                            class="schedule-booking schedule-booking-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                            style="--booking-top: <?= $eventTop ?>%; --booking-height: <?= $eventHeight ?>%;"
                                            title="<?= htmlspecialchars($reservation['customer_name'] . ' · ' . substr($reservation['start_time'], 0, 5) . '–' . substr($reservation['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <strong><?= htmlspecialchars($reservation['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span><?= htmlspecialchars(substr($reservation['start_time'], 0, 5) . '–' . substr($reservation['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($paymentLabels[$paymentStatus] ?? $paymentStatus, ENT_QUOTES, 'UTF-8') ?></span>
                                        </article>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
