<?php

class Report
{
    public static function getSummary(string $periodStart, string $periodEnd): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(
                    CASE
                        WHEN payment_status = 'paid' AND status <> 'cancelled' THEN total
                        ELSE 0
                    END
                ), 0) AS received_total,
                COALESCE(SUM(
                    CASE WHEN status <> 'cancelled' THEN 1 ELSE 0 END
                ), 0) AS reservation_count,
                COALESCE(SUM(
                    CASE
                        WHEN status <> 'cancelled'
                        THEN TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 3600
                        ELSE 0
                    END
                ), 0) AS usage_hours
             FROM reservations
             WHERE reservation_date >= :period_start
               AND reservation_date < :period_end"
        );
        $stmt->execute([
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'received_total' => (float) $summary['received_total'],
            'reservation_count' => (int) $summary['reservation_count'],
            'usage_hours' => (float) $summary['usage_hours'],
        ];
    }

    public static function getStatusCounts(string $periodStart, string $periodEnd): array
    {
        global $pdo;

        $statusCounts = [
            'ordered' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];
        $stmt = $pdo->prepare(
            'SELECT status, COUNT(*) AS reservation_count
             FROM reservations
             WHERE reservation_date >= :period_start
               AND reservation_date < :period_end
             GROUP BY status'
        );
        $stmt->execute([
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $statusCounts[$row['status']] = (int) $row['reservation_count'];
        }

        return $statusCounts;
    }

    public static function getRoomUsage(string $periodStart, string $periodEnd): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT
                room.room_name,
                COUNT(reservation.id) AS reservation_count,
                SUM(TIME_TO_SEC(TIMEDIFF(reservation.end_time, reservation.start_time)) / 3600) AS usage_hours
             FROM reservations reservation
             INNER JOIN rooms room ON room.id = reservation.room_id
             WHERE reservation.reservation_date >= :period_start
               AND reservation.reservation_date < :period_end
               AND reservation.status <> 'cancelled'
             GROUP BY room.id, room.room_name
             ORDER BY usage_hours DESC, room.room_name"
        );
        $stmt->execute([
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]);

        return array_map(
            static function (array $room): array {
                $room['reservation_count'] = (int) $room['reservation_count'];
                $room['usage_hours'] = (float) $room['usage_hours'];

                return $room;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function getOverdueUnpaidReservations(string $today, string $currentTime): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT
                reservation.id,
                reservation.customer_name,
                reservation.phone_number,
                room.room_name,
                reservation.reservation_date,
                reservation.start_time,
                reservation.end_time,
                reservation.total
             FROM reservations reservation
             INNER JOIN rooms room ON room.id = reservation.room_id
             WHERE (
                    reservation.reservation_date < :day_before
                    OR (
                        reservation.reservation_date = :same_day
                        AND reservation.end_time <= :current_time
                    )
               )
               AND reservation.payment_status = 'unpaid'
               AND reservation.status <> 'cancelled'
             ORDER BY reservation.reservation_date, reservation.start_time, reservation.id"
        );
        $stmt->execute([
            'day_before' => $today,
            'same_day' => $today,
            'current_time' => $currentTime,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
