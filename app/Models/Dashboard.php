<?php

class Dashboard
{
    public static function getSummary(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            "SELECT
                (SELECT COUNT(*)
                 FROM reservations
                 WHERE reservation_date = CURRENT_DATE
                   AND status <> 'cancelled') AS reservations_today,
                (SELECT COUNT(DISTINCT r.room_id)
                 FROM reservations r
                 INNER JOIN rooms room ON room.id = r.room_id AND room.status = 1
                 WHERE r.reservation_date = CURRENT_DATE
                   AND r.status <> 'cancelled') AS rooms_scheduled_today,
                (SELECT COUNT(*)
                 FROM rooms
                 WHERE status = 1) AS active_rooms,
                (SELECT COUNT(*)
                 FROM reservations
                 WHERE status = 'completed'
                   AND reservation_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                   AND reservation_date < DATE_ADD(DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'), INTERVAL 1 MONTH)) AS completed_this_month,
                (SELECT COUNT(*)
                 FROM reservations
                 WHERE status = 'ordered'
                   AND reservation_date > CURRENT_DATE) AS upcoming_reservations"
        );

        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        foreach ($summary as $key => $value) {
            $summary[$key] = (int) $value;
        }

        return $summary;
    }

    public static function getTodaySchedule(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            "SELECT
                room.id AS room_id,
                room.room_name,
                room.capacity,
                reservation.id AS reservation_id,
                reservation.customer_name,
                reservation.start_time,
                reservation.end_time
             FROM rooms room
             LEFT JOIN reservations reservation
                ON reservation.room_id = room.id
                AND reservation.reservation_date = CURRENT_DATE
                AND reservation.status <> 'cancelled'
             WHERE room.status = 1
             ORDER BY room.room_name, reservation.start_time"
        );

        $rooms = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $roomId = (int) $row['room_id'];

            if (!isset($rooms[$roomId])) {
                $rooms[$roomId] = [
                    'name' => $row['room_name'],
                    'capacity' => (int) $row['capacity'],
                    'reservations' => [],
                ];
            }

            if ($row['reservation_id'] !== null) {
                $rooms[$roomId]['reservations'][] = [
                    'customer_name' => $row['customer_name'],
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                ];
            }
        }

        return array_values($rooms);
    }

    public static function getMonthlyRoomUsage(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            "SELECT
                room.room_name,
                COUNT(reservation.id) AS reservation_count
             FROM rooms room
             LEFT JOIN reservations reservation
                ON reservation.room_id = room.id
                AND reservation.status <> 'cancelled'
                AND reservation.reservation_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                AND reservation.reservation_date < DATE_ADD(DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'), INTERVAL 1 MONTH)
             WHERE room.status = 1
             GROUP BY room.id, room.room_name
             ORDER BY reservation_count DESC, room.room_name"
        );

        return array_map(
            static function (array $room): array {
                $room['reservation_count'] = (int) $room['reservation_count'];

                return $room;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function getRecentReservations(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            "SELECT
                reservation.customer_name,
                reservation.phone_number,
                room.room_name,
                reservation.reservation_date,
                reservation.start_time,
                reservation.end_time,
                reservation.total,
                reservation.status,
                reservation.payment_status
             FROM reservations reservation
             INNER JOIN rooms room ON room.id = reservation.room_id
             ORDER BY reservation.created_at DESC, reservation.id DESC
             LIMIT 5"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
