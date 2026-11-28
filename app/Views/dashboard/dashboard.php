<?php
$summary = $viewData['summary'];
$todaySchedule = $viewData['todaySchedule'];
$roomUsage = $viewData['roomUsage'];
$recentReservations = $viewData['recentReservations'];
$maxRoomUsage = max(array_column($roomUsage, 'reservation_count') ?: [0]);

$weekdayNames = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$monthNames = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$todayLabel = $weekdayNames[(int) date('N')] . ', ' . date('d') . ' ' . $monthNames[(int) date('n')] . ' ' . date('Y');
$monthLabel = $monthNames[(int) date('n')] . ' ' . date('Y');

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
<div class="dashboard-page">
    <section class="dashboard-summary" aria-label="Ringkasan operasional">
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Reservasi hari ini</span>
            <strong><?= $summary['reservations_today'] ?></strong>
            <span class="dashboard-stat-note"><?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Ruangan terjadwal hari ini</span>
            <strong><?= $summary['rooms_scheduled_today'] ?> / <?= $summary['active_rooms'] ?></strong>
            <span class="dashboard-stat-note">Ruangan aktif yang memiliki jadwal</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Reservasi selesai bulan ini</span>
            <strong><?= $summary['completed_this_month'] ?></strong>
            <span class="dashboard-stat-note"><?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Reservasi mendatang</span>
            <strong><?= $summary['upcoming_reservations'] ?></strong>
            <span class="dashboard-stat-note">Jadwal setelah hari ini</span>
        </article>
    </section>

    <section class="dashboard-overview">
        <article class="dashboard-panel schedule-panel">
            <div class="dashboard-panel-heading">
                <div>
                    <h2>Jadwal hari ini</h2>
                </div>
            </div>
            <?php if ($todaySchedule === []): ?>
                <p class="dashboard-empty">Belum ada ruangan aktif.</p>
            <?php else: ?>
                <div class="schedule-list">
                    <?php foreach ($todaySchedule as $room): ?>
                        <div class="schedule-row">
                            <div class="schedule-room">
                                <strong><?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= count($room['reservations']) ?> jadwal</span>
                            </div>
                            <div class="schedule-track" aria-label="<?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?> schedule">
                                <?php if ($room['reservations'] === []): ?>
                                    <span class="schedule-empty">Tidak ada jadwal</span>
                                <?php else: ?>
                                    <?php foreach ($room['reservations'] as $reservation): ?>
                                        <?php
                                        $startMinutes = ((int) substr($reservation['start_time'], 0, 2) * 60)
                                            + (int) substr($reservation['start_time'], 3, 2);
                                        $endMinutes = ((int) substr($reservation['end_time'], 0, 2) * 60)
                                            + (int) substr($reservation['end_time'], 3, 2);
                                        $visibleStart = max($startMinutes, 8 * 60);
                                        $visibleEnd = min($endMinutes, 21 * 60);
                                        $eventLeft = (($visibleStart - (8 * 60)) / (13 * 60)) * 100;
                                        $eventWidth = max((($visibleEnd - $visibleStart) / (13 * 60)) * 100, 2);
                                        ?>
                                        <?php if ($visibleEnd > $visibleStart): ?>
                                            <span
                                                class="schedule-event"
                                                style="--event-left: <?= $eventLeft ?>%; --event-width: <?= $eventWidth ?>%;"
                                                title="<?= htmlspecialchars($reservation['customer_name'] . ' · ' . substr($reservation['start_time'], 0, 5) . '–' . substr($reservation['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                                            >
                                                <?= htmlspecialchars(substr($reservation['start_time'], 0, 5) . ' ' . $reservation['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="schedule-scale" aria-hidden="true">
                    <div class="schedule-scale-track">
                        <?php foreach (range(8, 21) as $hour): ?>
                            <span style="--hour-offset: <?= (($hour - 8) / 13) * 100 ?>%;"><?= sprintf('%02d:00', $hour) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel usage-panel">
            <div class="dashboard-panel-heading">
                <div>
                    <h2>Pemakaian ruangan</h2>
                </div>
            </div>

            <?php if ($roomUsage === []): ?>
                <p class="dashboard-empty">Belum ada ruangan aktif.</p>
            <?php else: ?>
                <div class="room-usage-list">
                    <?php foreach ($roomUsage as $room): ?>
                        <?php $usageWidth = $maxRoomUsage > 0 ? ($room['reservation_count'] / $maxRoomUsage) * 100 : 0; ?>
                        <div class="room-usage-item">
                            <div class="room-usage-heading">
                                <span><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span><?= $room['reservation_count'] ?> reservasi</span>
                            </div>
                            <div class="room-usage-track">
                                <span style="width: <?= $usageWidth ?>%;"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <section class="dashboard-panel recent-panel">
        <div class="dashboard-panel-heading">
            <div>
                <h2>Reservasi terbaru</h2>
            </div>
            <a class="dashboard-link" href="index.php?page=reservations">Lihat reservasi</a>
        </div>

        <?php if ($recentReservations === []): ?>
            <p class="dashboard-empty">Belum ada reservasi.</p>
        <?php else: ?>
            <div class="recent-table-wrap">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Pemesan</th>
                            <th>Ruangan</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReservations as $reservation): ?>
                            <?php
                            $status = $reservation['status'];
                            $paymentStatus = $reservation['payment_status'];
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($reservation['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="table-subtext"><?= htmlspecialchars($reservation['phone_number'], ENT_QUOTES, 'UTF-8') ?></span>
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
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>