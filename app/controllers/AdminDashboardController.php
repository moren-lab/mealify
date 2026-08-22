<?php
// app/controllers/AdminDashboardController.php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/MealLog.php';
require_once __DIR__ . '/../models/UserActivity.php';

class AdminDashboardController
{
    private $userModel;
    private $mealLogModel;
    private $activityModel;

    public function __construct(mysqli $conn)
    {
        $this->userModel     = new User($conn);
        $this->mealLogModel  = new MealLog($conn);
        $this->activityModel = new UserActivity($conn);
    }

    public function getOverview(): array
    {
        $totalMahasiswa = $this->userModel->countByRole('mahasiswa');

        $dailySummary  = $this->mealLogModel->getDailySummaryGlobal();
        $dailyActivity = $this->activityModel->getDailyActiveUsers();

        $labels   = [];
        $kalori   = [];
        $protein  = [];
        $carbs    = [];
        $fat      = [];

        foreach ($dailySummary as $row) {
            $labels[]  = $row['log_date'];
            $kalori[]  = (int)$row['total_calories'];
            $protein[] = (float)$row['total_protein'];
            $carbs[]   = (float)$row['total_carbs'];
            $fat[]     = (float)$row['total_fat'];
        }

        $streakLabels = [];
        $streakValues = [];
        foreach ($dailyActivity as $row) {
            $streakLabels[] = $row['activity_date'];
            $streakValues[] = (int)$row['active_users'];
        }

        return [
            'total_mahasiswa' => $totalMahasiswa,
            'chart_nutrition' => [
                'labels'  => $labels,
                'kalori'  => $kalori,
                'protein' => $protein,
                'carbs'   => $carbs,
                'fat'     => $fat,
            ],
            'chart_streak' => [
                'labels'       => $streakLabels,
                'active_users' => $streakValues,
            ],
        ];
    }
}
