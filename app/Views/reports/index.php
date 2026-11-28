<?php
$summary = $viewData['summary'];
$statusCounts = $viewData['statusCounts'];
$roomUsage = $viewData['roomUsage'];
$overdueUnpaid = $viewData['overdueUnpaid'];
$overdueTotal = array_sum(array_map(
    static fn (array $reservation): float => (float) $reservation['total'],
    $overdueUnpaid
));

$statusLabels = [
    'ordered' => 'Dipesan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];

$formatHours = static function (float $hours): string {
    return number_format(
        $hours,
        floor($hours) === $hours ? 0 : 1,
        ',',
        '.'
    ) . ' jam';
};

$formatDate = static function (string $date): string {
    $timestamp = strtotime($date);

    return date('d/m/Y', $timestamp);
};
?>
<div class="reports-page">
    <div class="reports-toolbar">
        <form class="reports-period-form" action="index.php" method="get">
            <input type="hidden" name="page" value="reports">
            <label for="report-month">Periode</label>
            <input
                id="report-month"
                name="month"
                type="month"
                value="<?= htmlspecialchars($viewData['month'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >
            <button type="submit">Tampilkan</button>
        </form>
    </div>

    <section class="reports-summary" aria-label="Ringkasan laporan">
        <article class="report-stat">
            <span class="report-stat-label">Total pendapatan diterima</span>
            <strong>Rp <?= number_format($summary['received_total'], 0, ',', '.') ?></strong>
            <span class="report-stat-note">Dari reservasi lunas · <?= htmlspecialchars($viewData['monthLabel'], ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="report-stat">
            <span class="report-stat-label">Jumlah reservasi</span>
            <strong><?= $summary['reservation_count'] ?></strong>
            <span class="report-stat-note">Reservasi aktif pada periode ini</span>
        </article>
        <article class="report-stat">
            <span class="report-stat-label">Jumlah jam pemakaian</span>
            <strong><?= htmlspecialchars($formatHours($summary['usage_hours']), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-stat-note">Akumulasi seluruh ruangan</span>
        </article>
    </section>

    <section class="reports-overview">
        <article class="report-panel">
            <div class="report-panel-heading">
                <div>
                    <h2>Reservasi per status</h2>
                    <p><?= htmlspecialchars($viewData['monthLabel'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statusLabels as $status => $label): ?>
                            <tr>
                                <td>
                                    <span class="report-status report-status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td><?= $statusCounts[$status] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="report-panel">
            <div class="report-panel-heading">
                <div>
                    <h2>Pemakaian per ruangan</h2>
                    <p>Reservasi dan durasi</p>
                </div>
            </div>

            <?php if ($roomUsage === []): ?>
                <p class="report-empty">Belum ada pemakaian ruangan pada periode ini.</p>
            <?php else: ?>
                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Ruangan</th>
                                <th>Reservasi</th>
                                <th>Total jam</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roomUsage as $room): ?>
                                <tr>
                                    <td><?= htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $room['reservation_count'] ?></td>
                                    <td><?= htmlspecialchars($formatHours($room['usage_hours']), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <section class="report-panel report-overdue-panel">
        <div class="report-panel-heading report-overdue-heading">
            <div>
                <h2>Tagihan reservasi belum lunas</h2>
                <p>Reservasi yang waktu pemakaiannya sudah lewat dan belum dibayar</p>
            </div>
            <div class="report-overdue-total">
                <strong><?= count($overdueUnpaid) ?></strong>
                <span>Rp <?= number_format($overdueTotal, 0, ',', '.') ?></span>
            </div>
        </div>

        <?php if ($overdueUnpaid === []): ?>
            <p class="report-empty">Tidak ada tagihan reservasi yang lewat jatuh tempo.</p>
        <?php else: ?>
            <div class="report-table-wrap">
                <table class="report-table report-overdue-table">
                    <thead>
                        <tr>
                            <th>Pemesan</th>
                            <th>Ruangan</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Tagihan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdueUnpaid as $reservation): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($reservation['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="report-subtext"><?= htmlspecialchars($reservation['phone_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td><?= htmlspecialchars($reservation['room_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($formatDate($reservation['reservation_date']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(substr($reservation['start_time'], 0, 5) . '–' . substr($reservation['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>Rp <?= number_format((float) $reservation['total'], 0, ',', '.') ?></td>
                                <td>
                                    <a class="report-action-link" href="index.php?page=reservations&amp;edit=<?= (int) $reservation['id'] ?>">Perbarui pembayaran</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
