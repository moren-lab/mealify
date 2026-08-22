<?php
require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . '/../helpers/env.php';

class Database {
    public function connect() {
        Env::load();

        $conn = new mysqli(
            Env::get("DB_HOST"),
            Env::get("DB_USER"),
            Env::get("DB_PASS"),
            Env::get("DB_NAME")
        );

        if ($conn->connect_error) {
            die("DB Connection Error: " . $conn->connect_error);
        }

        $conn->set_charset("utf8mb4");
        return $conn;
    }
}
