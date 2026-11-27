<?php

class User {
    public static function searchByUsername($username){
        global $pdo;

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND status = 1');
        $stmt->execute([$username]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}