<?php

class Reservation
{
    public static function getActiveRooms(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            'SELECT id, room_name
             FROM rooms
             WHERE status = 1
             ORDER BY room_name'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getFiltered(array $filters): array
    {
        global $pdo;

        $conditions = [];
        $parameters = [];

        if ($filters['search'] !== '') {
            $conditions[] = '(reservation.customer_name LIKE :customer_search
                OR reservation.phone_number LIKE :phone_search)';
            $searchTerm = '%' . $filters['search'] . '%';
            $parameters['customer_search'] = $searchTerm;
            $parameters['phone_search'] = $searchTerm;
        }

        if ($filters['date'] !== '') {
            $conditions[] = 'reservation.reservation_date = :reservation_date';
            $parameters['reservation_date'] = $filters['date'];
        }

        if ($filters['room_id'] !== '') {
            $conditions[] = 'reservation.room_id = :room_id';
            $parameters['room_id'] = $filters['room_id'];
        }

        if ($filters['status'] !== '') {
            $conditions[] = 'reservation.status = :status';
            $parameters['status'] = $filters['status'];
        }

        $whereClause = $conditions === []
            ? ''
            : 'WHERE ' . implode(' AND ', $conditions);

        $stmt = $pdo->prepare(
            "SELECT
                reservation.id,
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
             $whereClause
             ORDER BY reservation.reservation_date DESC,
                reservation.start_time DESC,
                reservation.id DESC"
        );
        $stmt->execute($parameters);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
