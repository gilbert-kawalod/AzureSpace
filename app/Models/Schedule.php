<?php

class Schedule
{
    public static function getReservationsForDate(string $date): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT
                room.id AS room_id,
                room.room_name,
                room.capacity,
                reservation.id AS reservation_id,
                reservation.customer_name,
                reservation.start_time,
                reservation.end_time,
                reservation.status,
                reservation.payment_status
             FROM rooms room
             LEFT JOIN reservations reservation
                ON reservation.room_id = room.id
                AND reservation.reservation_date = :reservation_date
                AND reservation.status <> 'cancelled'
             WHERE room.status = 1
             ORDER BY room.room_name, reservation.start_time"
        );
        $stmt->execute(['reservation_date' => $date]);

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
                    'status' => $row['status'],
                    'payment_status' => $row['payment_status'],
                ];
            }
        }

        return array_values($rooms);
    }
}
