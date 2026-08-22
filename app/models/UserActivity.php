<?php
// app/models/UserActivity.php

class UserActivity
{
    private $db;

    public function __construct(mysqli $conn)
    {
        $this->db = $conn;
    }

    // Berapa mahasiswa menyelesaikan streak (3 meal) per tanggal
    public function getDailyActiveUsers(): array
    {
        $sql = "SELECT activity_date, COUNT(*) AS active_users
                FROM user_activity
                GROUP BY activity_date
                ORDER BY activity_date ASC";
        $res = $this->db->query($sql);

        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
}
