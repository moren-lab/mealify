<?php
// app/controllers/MealPlannerController.php

require_once __DIR__ . '/../helpers/Session.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/env.php';

class MealPlannerController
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

    /** Halaman daftar meal planner */
    public function index(): array
    {
        $errors = [];
        $success = null;

        // Hapus rencana (action=delete&id=...)
        if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
            $id = (int) $_GET['id'];

            $stmt = $this->conn->prepare(
                "DELETE FROM meal_plans WHERE id = ? AND user_id = ?"
            );
            $stmt->bind_param("ii", $id, $this->user['id']);

            if ($stmt->execute()) {
                $success = "Rencana makan berhasil dihapus.";
            } else {
                $errors[] = "Gagal menghapus rencana makan.";
            }
            $stmt->close();
        }

        // Ambil semua meal plan milik user
        $stmt = $this->conn->prepare(
            "SELECT id, food_name, meal_type, meal_time, notes
             FROM meal_plans
             WHERE user_id = ?
             ORDER BY meal_time ASC"
        );
        $stmt->bind_param("i", $this->user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $plans = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (isset($_GET['saved']) && $_GET['saved'] == 1) {
            $success = "Rencana makan berhasil disimpan.";
        }

        return [
            'plans'   => $plans,
            'errors'  => $errors,
            'success' => $success,
        ];
    }

    /** Halaman form tambah / edit meal planner */
    public function form(): array
    {
        $errors  = [];
        $success = null;

        $id     = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $isEdit = $id !== null;

        $food_name = '';
        $meal_type = '';
        $time_only = '';
        $notes     = '';

        // Submit form
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
            $isEdit = $id !== null;

            $food_name = trim($_POST['food_name'] ?? '');
            $meal_type = trim($_POST['meal_type'] ?? '');
            $time_only = trim($_POST['meal_time'] ?? '');
            $notes     = trim($_POST['notes'] ?? '');

            if ($food_name === '') $errors[] = 'Nama makanan wajib diisi.';
            if ($time_only === '') $errors[] = 'Jam makan wajib diisi.';
            if ($meal_type === '') $errors[] = 'Jenis waktu makan wajib dipilih.';

            $planned_at_str = null;
            $planned_at_obj = null;

            if (!$errors) {
                $today     = new DateTime('now');
                $date_part = $today->format('Y-m-d');
                $planned_at_obj = DateTime::createFromFormat('Y-m-d H:i', $date_part . ' ' . $time_only);

                if (!$planned_at_obj) {
                    $errors[] = 'Format jam makan tidak valid.';
                } else {
                    $planned_at_str = $planned_at_obj->format('Y-m-d H:i:s');
                }
            }

            if (!$errors && $planned_at_str) {
                // tentukan apakah jadwal baru di masa depan
                $now = new DateTime('now');

                // jika waktu jadwal masih di depan sekarang => boleh kirim notif (is_notified = 0)
                // jika waktu jadwal sudah lewat / sekarang => anggap sudah kadaluwarsa (is_notified = 1)
                $isNotified = ($planned_at_obj > $now) ? 0 : 1;

                if ($isEdit) {
                    // EDIT: update field + atur is_notified berdasar waktu baru
                    $stmt = $this->conn->prepare(
                        "UPDATE meal_plans
                         SET food_name = ?, meal_type = ?, meal_time = ?, notes = ?, is_notified = ?
                         WHERE id = ? AND user_id = ?"
                    );
                    $stmt->bind_param(
                        "ssssiii",
                        $food_name,
                        $meal_type,
                        $planned_at_str,
                        $notes,
                        $isNotified,
                        $id,
                        $this->user['id']
                    );
                    if ($stmt->execute()) {
                        $success = 'Rencana makan berhasil diperbarui.';
                    } else {
                        $errors[] = 'Gagal memperbarui rencana makan.';
                    }
                    $stmt->close();
                } else {
                    // INSERT: biarkan is_notified default (0) dari DB atau set eksplisit 0
                    $stmt = $this->conn->prepare(
                        "INSERT INTO meal_plans (user_id, food_name, meal_type, meal_time, notes, is_notified)
                         VALUES (?, ?, ?, ?, ?, 0)"
                    );
                    $stmt->bind_param(
                        "issss",
                        $this->user['id'],
                        $food_name,
                        $meal_type,
                        $planned_at_str,
                        $notes
                    );
                    if ($stmt->execute()) {
                        header("Location: meal_planner.php?saved=1");
                        exit;
                    } else {
                        $errors[] = 'Gagal menyimpan rencana makan.';
                    }
                    $stmt->close();
                }
            }
        }
        // Halaman edit first load
        elseif ($isEdit) {
            $stmt = $this->conn->prepare(
                "SELECT food_name, meal_type, meal_time, notes
                 FROM meal_plans
                 WHERE id = ? AND user_id = ?"
            );
            $stmt->bind_param("ii", $id, $this->user['id']);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($row = $res->fetch_assoc()) {
                $food_name = $row['food_name'];
                $meal_type = $row['meal_type'];
                $notes     = $row['notes'];
                $time_only = (new DateTime($row['meal_time']))->format('H:i');
            } else {
                $errors[] = 'Data rencana makan tidak ditemukan.';
                $id = null;
                $isEdit = false;
            }
            $stmt->close();
        }

        return compact(
            'errors',
            'success',
            'id',
            'isEdit',
            'food_name',
            'meal_type',
            'time_only',
            'notes'
        );
    }
}
