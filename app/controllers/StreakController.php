<?php
// app/controllers/StreakController.php

require_once __DIR__ . '/../helpers/Session.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/env.php';
require_once __DIR__ . '/../classes/ApiClientEdamamFoodDatabase.php';

class StreakController
{
    private $conn;
    private $user;

    public function __construct()
    {
        Session::start();
        $this->user = Session::get('user');

        if (!$this->user) {
            header("Location: ../auth/login.php");
            exit;
        }

        Env::load();
        $tz = Env::get('APP_TIMEZONE', 'Asia/Jakarta');
        @date_default_timezone_set($tz);

        $db = new Database();
        $this->conn = $db->connect();
    }

    public function handle(): array
    {
        $errors  = [];
        $success = null;

        $userId = (int)$this->user['id'];
        $now    = new DateTime('now');
        $today  = $now->format('Y-m-d');

        // ====== HANDLE INPUT MAKANAN (POST) ======
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mealType = $_POST['meal_type'] ?? '';
            $mealName = trim($_POST['food_name'] ?? '');

            $canonical = $this->normalizeMealType($mealType);

            if (!$canonical) {
                $errors[] = 'Jenis makan tidak valid.';
            }

            if ($mealName === '') {
                $errors[] = 'Nama/menu makanan wajib diisi.';
            }

            // validasi jam makan
            if (!$errors && !$this->isWithinValidWindow($canonical, $now)) {
                if ($canonical === 'breakfast') {
                    $errors[] = 'Sarapan hanya bisa diisi antara jam 05:00 - 10:59.';
                } elseif ($canonical === 'lunch') {
                    $errors[] = 'Makan siang hanya bisa diisi antara jam 11:00 - 15:59.';
                } elseif ($canonical === 'dinner') {
                    $errors[] = 'Makan malam hanya bisa diisi antara jam 17:00 - 22:59.';
                }
            }

            if (!$errors) {
                // defaults
                $calories = 0;
                $protein  = 0.0;
                $carbs    = 0.0;
                $fat      = 0.0;
                $nutrientSource = 'unknown';
                $apiError = null;

                // use Food Database client
                try {
                    $client = new ApiClientEdamamFoodDatabase();

                    // try direct query (StreakController will send simple menu text)
                    $nut = $client->getNutritionForQuery($mealName);

                    if (!empty($nut) && !empty($nut['source']) && $nut['source'] === 'edamam' && ((int)$nut['calories'] > 0 || (float)$nut['protein'] > 0)) {
                        $calories = (int)$nut['calories'];
                        $protein  = (float)$nut['protein'];
                        $carbs    = (float)$nut['carbs'];
                        $fat      = (float)$nut['fat'];
                        $nutrientSource = 'edamam';
                    } else {
                        // If Edamam returned source 'none' or zeros, keep nutrientSource 'none' and we'll fallback later
                        $nutrientSource = $nut['source'] ?? 'none';
                    }
                } catch (Throwable $e) {
                    $apiError = $e->getMessage();
                    $nutrientSource = 'error';
                }

                // If Edamam didn't provide usable data, try basic local mapping (DB) BEFORE estimator fallback.
                if ($nutrientSource !== 'edamam') {
                    // try food_mappings table (admin can populate)
                    $mapped = $this->findMapping($mealName);
                    if ($mapped) {
                        $calories = (int)$mapped['calories'];
                        $protein  = (float)$mapped['protein'];
                        $carbs    = (float)$mapped['carbs'];
                        $fat      = (float)$mapped['fat'];
                        $nutrientSource = 'mapping';
                    } else {
                        // last resort: use estimator (approx)
                        list($f_cal, $f_prot, $f_carbs, $f_fat) = $this->estimateNutritionFromName($mealName);
                        $calories = (int)$f_cal;
                        $protein  = (float)$f_prot;
                        $carbs    = (float)$f_carbs;
                        $fat      = (float)$f_fat;
                        $nutrientSource = 'estimated';
                    }
                }

                // =======================
                // SIMPAN / UPDATE meal_logs (tambahkan nutrient_source)
                // =======================
                $stmt = $this->conn->prepare(
                    "SELECT id FROM meal_logs
                     WHERE user_id = ? AND log_date = ? AND meal_type = ?
                     LIMIT 1"
                );
                $stmt->bind_param("iss", $userId, $today, $canonical);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();
                $stmt->close();

                if ($row) {
                    // update
                    $stmt = $this->conn->prepare(
                        "UPDATE meal_logs
                         SET meal_name = ?, logged_at = NOW(),
                             calories = ?, protein = ?, carbs = ?, fat = ?, nutrient_source = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param(
                        "sidddssi",
                        $mealName,
                        $calories,
                        $protein,
                        $carbs,
                        $fat,
                        $nutrientSource,
                        $row['id']
                    );
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // insert
                    $stmt = $this->conn->prepare(
                        "INSERT INTO meal_logs (user_id, meal_type, meal_name, log_date, logged_at, calories, protein, carbs, fat, nutrient_source)
                         VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "isssidddss",
                        $userId,
                        $canonical,
                        $mealName,
                        $today,
                        $calories,
                        $protein,
                        $carbs,
                        $fat,
                        $nutrientSource
                    );
                    $stmt->execute();
                    $stmt->close();
                }

                // update streak activity
                $this->updateDailyActivity($userId, $today);

                // message
                $success = 'Makanan untuk ' . $this->labelMealType($canonical) . ' berhasil disimpan.';
                if ($nutrientSource === 'edamam') {
                    $success .= ' (Nutrisi: Edamam)';
                } elseif ($nutrientSource === 'mapping') {
                    $success .= ' (Nutrisi: dari mapping lokal)';
                } else {
                    $success .= ' (Nutrisi: perkiraan).';
                }

                if ($apiError) {
                    $success .= ' (Catatan API: ' . htmlspecialchars($apiError) . ')';
                }
            }
        }

        // ====== DATA UNTUK HALAMAN ======

        // log hari ini
        $todayLogs = $this->getTodayLogs($userId, $today);

        // streak
        $streak = $this->calculateStreak($userId);

        // data kalender
        $todayDt = new DateTime('today');
        $year    = isset($_GET['year']) ? (int)$_GET['year'] : (int)$todayDt->format('Y');

        $activeDates = $this->getActiveDates($userId, $year);

        return compact('errors', 'success', 'todayLogs', 'streak', 'year', 'activeDates');
    }

    // ---------------- Helpers ----------------

    private function findMapping(string $mealName)
    {
        // basic exact or LIKE match against food_mappings table
        $q = strtolower(trim($mealName));
        $stmt = $this->conn->prepare("SELECT * FROM food_mappings WHERE LOWER(keyword) = ? LIMIT 1");
        $stmt->bind_param("s", $q);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        if ($row) return $row;

        // try LIKE search (contains)
        $like = '%' . $q . '%';
        $stmt = $this->conn->prepare("SELECT * FROM food_mappings WHERE LOWER(keyword) LIKE ? LIMIT 1");
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    private function buildIngredientsTextFromMenu(string $mealName): string
    {
        // not used in FoodDB flow, kept for compatibility
        $text = trim($mealName);
        $parts = preg_split('/\s*\+\s*/', $text);
        $parts = array_filter(array_map('trim', $parts));
        if (empty($parts)) return $text;
        $lines = [];
        foreach ($parts as $p) {
            if (!preg_match('/\d/', $p)) {
                $lines[] = '1 serving ' . $p;
            } else {
                $lines[] = $p;
            }
        }
        return implode("\n", $lines);
    }

    private function estimateNutritionFromName(string $mealName): array
    {
        // simple fallback same as before (kept minimal)
        $lower = strtolower($mealName);
        $map = [
            'chicken breast' => [165, 31.0, 0.0, 3.6],
            'chicken' => [300, 28.0, 5.0, 15.0],
            'rice' => [200, 4.0, 45.0, 0.5],
            'nasi' => [200, 4.0, 45.0, 0.5],
            'salad' => [80, 2.0, 6.0, 6.0],
            'beef' => [250, 26.0, 0.0, 15.0],
            'egg' => [78, 6.0, 0.6, 5.0],
            'oatmeal' => [150, 5.0, 27.0, 3.0],
        ];
        foreach ($map as $k => $v) {
            if (strpos($lower, $k) !== false) {
                return [$v[0], $v[1], $v[2], $v[3]];
            }
        }
        return [250, 10.0, 30.0, 10.0];
    }

    private function normalizeMealType(string $input): ?string
    {
        $input = strtolower($input);
        switch ($input) {
            case 'breakfast':
            case 'sarapan':
                return 'breakfast';
            case 'lunch':
            case 'makan_siang':
            case 'makan siang':
                return 'lunch';
            case 'dinner':
            case 'makan_malam':
            case 'makan malam':
                return 'dinner';
            default:
                return null;
        }
    }

    private function labelMealType(string $canonical): string
    {
        switch ($canonical) {
            case 'breakfast': return 'sarapan';
            case 'lunch':     return 'makan siang';
            case 'dinner':    return 'makan malam';
            default:          return $canonical;
        }
    }

    private function isWithinValidWindow(string $canonical, DateTime $now): bool
    {
        $time = $now->format('H:i');
        switch ($canonical) {
            case 'breakfast':
                return ($time >= '05:00' && $time <= '10:59');
            case 'lunch':
                return ($time >= '11:00' && $time <= '15:59');
            case 'dinner':
                return ($time >= '17:00' && $time <= '22:59');
            default:
                return false;
        }
    }

    private function getTodayLogs(int $userId, string $today): array
    {
        $stmt = $this->conn->prepare(
            "SELECT meal_type, meal_name, logged_at
             FROM meal_logs
             WHERE user_id = ? AND log_date = ?"
        );
        $stmt->bind_param("is", $userId, $today);
        $stmt->execute();
        $res = $stmt->get_result();

        $logs = ['breakfast'=>null,'lunch'=>null,'dinner'=>null];
        while ($row = $res->fetch_assoc()) {
            $type = $row['meal_type'];
            if (isset($logs[$type])) $logs[$type] = $row;
        }
        $stmt->close();
        return $logs;
    }

    private function updateDailyActivity(int $userId, string $dateStr): void
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT meal_type) AS cnt
             FROM meal_logs
             WHERE user_id = ?
               AND log_date = ?
               AND meal_type IN ('breakfast','lunch','dinner')"
        );
        $stmt->bind_param("is", $userId, $dateStr);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        if ((int)$row['cnt'] === 3) {
            $stmt = $this->conn->prepare(
                "INSERT IGNORE INTO user_activity (user_id, activity_date)
                 VALUES (?, ?)"
            );
            $stmt->bind_param("is", $userId, $dateStr);
            $stmt->execute();
            $stmt->close();
        }
    }

    private function calculateStreak(int $userId): int
    {
        $streak  = 0;
        $current = new DateTime('today');

        while (true) {
            $dateStr = $current->format('Y-m-d');

            $stmt = $this->conn->prepare(
                "SELECT 1 FROM user_activity
                 WHERE user_id = ? AND activity_date = ?
                 LIMIT 1"
            );
            $stmt->bind_param("is", $userId, $dateStr);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_row();
            $stmt->close();

            if ($exists) {
                $streak++;
                $current->modify('-1 day');
            } else {
                break;
            }
        }

        return $streak;
    }

    private function getActiveDates(int $userId, int $year): array
    {
        $stmt = $this->conn->prepare(
            "SELECT activity_date
             FROM user_activity
             WHERE user_id = ? AND YEAR(activity_date) = ?
             ORDER BY activity_date ASC"
        );
        $stmt->bind_param("ii", $userId, $year);
        $stmt->execute();
        $res = $stmt->get_result();

        $dates = [];
        while ($row = $res->fetch_assoc()) {
            $dates[] = $row['activity_date'];
        }
        $stmt->close();

        return $dates;
    }
}
