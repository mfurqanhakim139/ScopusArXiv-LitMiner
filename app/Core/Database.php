<?php
namespace App\Core;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $this->pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
    }

    public static function getConnection() {
        if (!defined('DB_NAME') || empty(DB_NAME)) {
            return null;
        }
        try {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance->pdo;
        } catch (PDOException $e) {
            error_log("ArXiv DB Connection Warning: " . $e->getMessage());
            return null;
        }
    }
}
