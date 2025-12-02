<?php

require_once __DIR__ . '/../db_config.php';

class Database
{
    private static $conn = null;  // no type hints to avoid issues

    public static function getConnection()
    {
        if (self::$conn === null) {
            self::$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

            if (self::$conn->connect_error) {
                // Die with clear message (will show in browser if error display is on)
                die("Database connection failed: " . self::$conn->connect_error);
            }

            self::$conn->set_charset('utf8mb4');
        }

        return self::$conn;
    }
}
?>