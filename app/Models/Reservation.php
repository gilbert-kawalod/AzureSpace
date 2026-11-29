<?php

class Reservation
{
    public static function completePastPaidReservations(): void
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET status = 'completed'
             WHERE status = 'ordered'
               AND payment_status = 'paid'
               AND (
                    reservation_date < CURRENT_DATE
                    OR (
                        reservation_date = CURRENT_DATE
                        AND end_time <= CURRENT_TIME
                    )
               )"
        );
        $stmt->execute();
    }

    public static function getActiveRooms(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            'SELECT id, room_name, rate_per_hour
             FROM rooms
             WHERE status = 1
             ORDER BY room_name'
        );

        return array_map(
            static function (array $room): array {
                $room['id'] = (int) $room['id'];
                $room['rate_per_hour'] = (float) $room['rate_per_hour'];

                return $room;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function getById(int $reservationId): array|false
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT
                reservation.id,
                reservation.room_id,
                reservation.customer_name,
                reservation.phone_number,
                reservation.institution,
                reservation.reservation_date,
                reservation.start_time,
                reservation.end_time,
                reservation.total,
                reservation.payment_status,
                reservation.status,
                room.room_name,
                room.rate_per_hour
             FROM reservations reservation
             INNER JOIN rooms room ON room.id = reservation.room_id
             WHERE reservation.id = :reservation_id'
        );
        $stmt->execute(['reservation_id' => $reservationId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function createIfAvailable(array $reservation): bool
    {
        global $pdo;

        $pdo->beginTransaction();

        try {
            $roomStmt = $pdo->prepare(
                'SELECT rate_per_hour
                 FROM rooms
                 WHERE id = :room_id AND status = 1
                 FOR UPDATE'
            );
            $roomStmt->execute(['room_id' => $reservation['room_id']]);
            $room = $roomStmt->fetch(PDO::FETCH_ASSOC);

            if ($room === false) {
                return false;
            }

            $conflictStmt = $pdo->prepare(
                "SELECT id
                 FROM reservations
                 WHERE room_id = :room_id
                   AND reservation_date = :reservation_date
                   AND status <> 'cancelled'
                   AND start_time < :end_time
                   AND end_time > :start_time
                 LIMIT 1
                 FOR UPDATE"
            );
            $conflictStmt->execute([
                'room_id' => $reservation['room_id'],
                'reservation_date' => $reservation['reservation_date'],
                'end_time' => $reservation['end_time'],
                'start_time' => $reservation['start_time'],
            ]);

            if ($conflictStmt->fetchColumn() !== false) {
                return false;
            }

            $durationHours = (int) substr($reservation['end_time'], 0, 2)
                - (int) substr($reservation['start_time'], 0, 2);
            $total = (float) $room['rate_per_hour'] * $durationHours;

            $insertStmt = $pdo->prepare(
                'INSERT INTO reservations (
                    room_id,
                    user_id,
                    customer_name,
                    phone_number,
                    institution,
                    reservation_date,
                    start_time,
                    end_time,
                    total
                ) VALUES (
                    :room_id,
                    :user_id,
                    :customer_name,
                    :phone_number,
                    :institution,
                    :reservation_date,
                    :start_time,
                    :end_time,
                    :total
                )'
            );
            $insertStmt->execute([
                'room_id' => $reservation['room_id'],
                'user_id' => $reservation['user_id'],
                'customer_name' => $reservation['customer_name'],
                'phone_number' => $reservation['phone_number'],
                'institution' => $reservation['institution'] === '' ? null : $reservation['institution'],
                'reservation_date' => $reservation['reservation_date'],
                'start_time' => $reservation['start_time'],
                'end_time' => $reservation['end_time'],
                'total' => $total,
            ]);

            $pdo->commit();

            return true;
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    public static function updateIfAvailable(
        int $reservationId,
        array $reservation,
        int $paidBy,
        bool $scheduleChanged
    ): bool {
        global $pdo;

        if ($scheduleChanged) {
            $pdo->beginTransaction();
        }

        try {
            $total = null;

            if ($scheduleChanged) {
                $roomStmt = $pdo->prepare(
                    'SELECT rate_per_hour
                     FROM rooms
                     WHERE id = :room_id AND status = 1
                     FOR UPDATE'
                );
                $roomStmt->execute(['room_id' => $reservation['room_id']]);
                $room = $roomStmt->fetch(PDO::FETCH_ASSOC);

                if ($room === false) {
                    return false;
                }

                $conflictStmt = $pdo->prepare(
                    "SELECT id
                     FROM reservations
                     WHERE room_id = :room_id
                       AND reservation_date = :reservation_date
                       AND id <> :reservation_id
                       AND status <> 'cancelled'
                       AND start_time < :end_time
                       AND end_time > :start_time
                     LIMIT 1
                     FOR UPDATE"
                );
                $conflictStmt->execute([
                    'room_id' => $reservation['room_id'],
                    'reservation_date' => $reservation['reservation_date'],
                    'reservation_id' => $reservationId,
                    'end_time' => $reservation['end_time'],
                    'start_time' => $reservation['start_time'],
                ]);

                if ($conflictStmt->fetchColumn() !== false) {
                    return false;
                }

                $durationHours = (int) substr($reservation['end_time'], 0, 2)
                    - (int) substr($reservation['start_time'], 0, 2);
                $total = (float) $room['rate_per_hour'] * $durationHours;
            }

            $updateStmt = $pdo->prepare(
                'UPDATE reservations
                 SET
                    paid_at = CASE
                        WHEN :clear_paid_at = 1 THEN NULL
                        WHEN payment_status = \'unpaid\' THEN CURRENT_TIMESTAMP
                        ELSE paid_at
                    END,
                    paid_by = CASE
                        WHEN :clear_paid_by = 1 THEN NULL
                        WHEN payment_status = \'unpaid\' THEN :paid_by
                        ELSE paid_by
                    END,
                    room_id = :room_id,
                    customer_name = :customer_name,
                    phone_number = :phone_number,
                    institution = :institution,
                    reservation_date = :reservation_date,
                    start_time = :start_time,
                    end_time = :end_time,
                    total = COALESCE(:total, total),
                    payment_status = :payment_status
                 WHERE id = :reservation_id
                   AND status = \'ordered\''
            );
            $updateStmt->execute([
                'clear_paid_at' => $reservation['payment_status'] === 'unpaid' ? 1 : 0,
                'clear_paid_by' => $reservation['payment_status'] === 'unpaid' ? 1 : 0,
                'paid_by' => $paidBy,
                'room_id' => $reservation['room_id'],
                'customer_name' => $reservation['customer_name'],
                'phone_number' => $reservation['phone_number'],
                'institution' => $reservation['institution'] === '' ? null : $reservation['institution'],
                'reservation_date' => $reservation['reservation_date'],
                'start_time' => $reservation['start_time'],
                'end_time' => $reservation['end_time'],
                'total' => $total,
                'payment_status' => $reservation['payment_status'],
                'reservation_id' => $reservationId,
            ]);

            if ($updateStmt->rowCount() === 0) {
                $statusStmt = $pdo->prepare(
                    'SELECT status FROM reservations WHERE id = :reservation_id'
                );
                $statusStmt->execute(['reservation_id' => $reservationId]);

                if ($statusStmt->fetchColumn() !== 'ordered') {
                    return false;
                }
            }

            if ($scheduleChanged) {
                $pdo->commit();
            }

            return true;
        } finally {
            if ($scheduleChanged && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    public static function cancel(int $reservationId): bool
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET status = 'cancelled'
             WHERE id = :reservation_id
               AND status = 'ordered'"
        );
        $stmt->execute(['reservation_id' => $reservationId]);

        return $stmt->rowCount() === 1;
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
