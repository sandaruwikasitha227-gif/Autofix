<?php
// PDO connection. WAMP default: user root, empty password.
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = '127.0.0.1'; $name = 'autofix_db'; $user = 'root'; $pass = '';
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            exit('Database connection failed. Check WAMP (MySQL running) and config/database.php.');
        }
    }
    return $pdo;
}