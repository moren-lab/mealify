<?php
// app/models/MealLog.php

class MealLog
{
    private $db;

    public function __construct(mysqli $conn)
    {
        $this->db = $conn;
    }

    // Ringkasan nutrisi harian untuk semua user (global)
    public function getDailySummaryGlobal(): array
    {
        $sql = "SELECT log_date,
                       SUM(calories) AS total_calories,
                       SUM(protein)  AS total_protein,
                       SUM(carbs)    AS total_carbs,
                       SUM(fat)      AS total_fat
                FROM meal_logs
                GROUP BY log_date
                ORDER BY log_date ASC";
        $res = $this->db->query($sql);

        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    // Ringkasan nutrisi harian per user (kalau nanti butuh detail mahasiswa)
    public function getDailySummaryByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT log_date,
                    SUM(calories) AS total_calories,
                    SUM(protein)  AS total_protein,
                    SUM(carbs)    AS total_carbs,
                    SUM(fat)      AS total_fat
             FROM meal_logs
             WHERE user_id = ?
             GROUP BY log_date
             ORDER BY log_date ASC"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();

        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();

        return $data;
    }
}
