<?php

class Settings
{
    public static function getRooms(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            'SELECT
                room.id,
                room.room_name,
                room.capacity,
                room.rate_per_hour,
                COUNT(reservation.id) AS reservation_count
             FROM rooms room
             LEFT JOIN reservations reservation ON reservation.room_id = room.id
             GROUP BY room.id, room.room_name, room.capacity, room.rate_per_hour
             ORDER BY room.room_name'
        );

        return array_map(
            static function (array $room): array {
                $room['id'] = (int) $room['id'];
                $room['capacity'] = (int) $room['capacity'];
                $room['rate_per_hour'] = (float) $room['rate_per_hour'];
                $room['reservation_count'] = (int) $room['reservation_count'];

                return $room;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function getRoomById(int $roomId): array|false
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT id, room_name, capacity, rate_per_hour
             FROM rooms
             WHERE id = :room_id'
        );
        $stmt->execute(['room_id' => $roomId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function roomNameExists(string $roomName, ?int $exceptRoomId = null): bool
    {
        global $pdo;

        $query = 'SELECT 1 FROM rooms WHERE room_name = :room_name';
        $parameters = ['room_name' => $roomName];

        if ($exceptRoomId !== null) {
            $query .= ' AND id <> :room_id';
            $parameters['room_id'] = $exceptRoomId;
        }

        $stmt = $pdo->prepare($query . ' LIMIT 1');
        $stmt->execute($parameters);

        return $stmt->fetchColumn() !== false;
    }

    public static function saveRoom(?int $roomId, string $roomName, int $capacity, float $ratePerHour): bool
    {
        global $pdo;

        if ($roomId === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO rooms (room_name, capacity, rate_per_hour)
                 VALUES (:room_name, :capacity, :rate_per_hour)'
            );
            $parameters = [
                'room_name' => $roomName,
                'capacity' => $capacity,
                'rate_per_hour' => $ratePerHour,
            ];
        } else {
            $stmt = $pdo->prepare(
                'UPDATE rooms
                 SET room_name = :room_name,
                     capacity = :capacity,
                     rate_per_hour = :rate_per_hour
                 WHERE id = :room_id'
            );
            $parameters = [
                'room_name' => $roomName,
                'capacity' => $capacity,
                'rate_per_hour' => $ratePerHour,
                'room_id' => $roomId,
            ];
        }

        return $stmt->execute($parameters);
    }

    public static function roomHasReservations(int $roomId): bool
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT 1 FROM reservations WHERE room_id = :room_id LIMIT 1'
        );
        $stmt->execute(['room_id' => $roomId]);

        return $stmt->fetchColumn() !== false;
    }

    public static function deleteRoomIfUnused(int $roomId): bool
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'DELETE FROM rooms
             WHERE id = :room_id
               AND NOT EXISTS (
                    SELECT 1
                    FROM reservations
                    WHERE room_id = :reservation_room_id
               )'
        );
        $stmt->execute([
            'room_id' => $roomId,
            'reservation_room_id' => $roomId,
        ]);

        return $stmt->rowCount() === 1;
    }

    public static function getStaff(): array
    {
        global $pdo;

        $stmt = $pdo->query(
            'SELECT id, name, username, role, status
             FROM users
             ORDER BY name'
        );

        return array_map(
            static function (array $staff): array {
                $staff['id'] = (int) $staff['id'];
                $staff['status'] = (int) $staff['status'];

                return $staff;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public static function getStaffById(int $staffId): array|false
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT id, name, username, role, status
             FROM users
             WHERE id = :staff_id'
        );
        $stmt->execute(['staff_id' => $staffId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function usernameExists(string $username, ?int $exceptStaffId = null): bool
    {
        global $pdo;

        $query = 'SELECT 1 FROM users WHERE username = :username';
        $parameters = ['username' => $username];

        if ($exceptStaffId !== null) {
            $query .= ' AND id <> :staff_id';
            $parameters['staff_id'] = $exceptStaffId;
        }

        $stmt = $pdo->prepare($query . ' LIMIT 1');
        $stmt->execute($parameters);

        return $stmt->fetchColumn() !== false;
    }

    public static function createStaff(
        string $name,
        string $username,
        string $passwordHash,
        string $role
    ): bool {
        global $pdo;

        $stmt = $pdo->prepare(
            'INSERT INTO users (name, username, password, role)
             VALUES (:name, :username, :password, :role)'
        );

        return $stmt->execute([
            'name' => $name,
            'username' => $username,
            'password' => $passwordHash,
            'role' => $role,
        ]);
    }

    public static function updateStaff(
        int $staffId,
        string $name,
        string $username,
        string $role,
        int $status
    ): bool {
        global $pdo;

        $stmt = $pdo->prepare(
            'UPDATE users
             SET name = :name,
                 username = :username,
                 role = :role,
                 status = :status
             WHERE id = :staff_id'
        );

        return $stmt->execute([
            'name' => $name,
            'username' => $username,
            'role' => $role,
            'status' => $status,
            'staff_id' => $staffId,
        ]);
    }
}
