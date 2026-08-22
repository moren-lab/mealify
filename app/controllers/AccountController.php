<?php
// app/controllers/AccountController.php

require_once __DIR__ . '/../helpers/Session.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/env.php';

class AccountController
{
    private $conn;
    private $user;

    public function __construct()
    {
        Session::start();
        $this->user = Session::get('user');

        if (!$this->user) {
            header("Location: /mealify/public/login.php");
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
        $userId  = (int)$this->user['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'update-profile') {
                $this->handleUpdateProfile($userId, $errors, $success);
            } elseif ($action === 'delete-account') {
                $this->handleDeleteAccount($userId);
                // handleDeleteAccount sudah redirect & exit
            }
        }

        // Upload avatar lewat form terpisah (method=post, enctype multipart)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload-avatar') {
            $this->handleUploadAvatar($userId, $errors, $success);
        }

        // Ambil data user terbaru
        // di dalam handle()
        $stmt = $this->conn->prepare(
            "SELECT id, name, email, role, weight_kg, goal_diet, goal_bulking, avatar, google_avatar_url
            FROM users
            WHERE id = ?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res   = $stmt->get_result();
        $row   = $res->fetch_assoc();
        $stmt->close();

        // fallback kalau belum punya nilai
        if (!$row) {
            $errors[] = "Data pengguna tidak ditemukan.";
        }

        return [
            'userRow' => $row,
            'errors'  => $errors,
            'success' => $success,
        ];
    }

    private function handleUpdateProfile(int $userId, array &$errors, ?string &$success): void
    {
        $name      = trim($_POST['name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $weightStr = trim($_POST['weight_kg'] ?? '');
        $goalDiet  = isset($_POST['goal_diet']) ? 1 : 0;
        $goalBulk  = isset($_POST['goal_bulking']) ? 1 : 0;

        if ($name === '') {
            $errors[] = 'Nama wajib diisi.';
        }
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        }

        $weight = null;
        if ($weightStr !== '') {
            if (!ctype_digit($weightStr)) {
                $errors[] = 'Berat badan harus berupa angka (kg).';
            } else {
                $weight = (int)$weightStr;
            }
        }

        if ($errors) return;

        $stmt = $this->conn->prepare(
            "UPDATE users
             SET name = ?, email = ?, weight_kg = ?, goal_diet = ?, goal_bulking = ?
             WHERE id = ?"
        );
        // weight_kg bisa null
        $stmt->bind_param(
            "ssiiii",
            $name,
            $email,
            $weight,
            $goalDiet,
            $goalBulk,
            $userId
        );

        if ($stmt->execute()) {
            $success = "Profil berhasil diperbarui.";

            // update session user (supaya header dll ikut berubah)
            $sessionUser           = $this->user;
            $sessionUser['name']   = $name;
            $sessionUser['email']  = $email;
            Session::set('user', $sessionUser);
            $this->user = $sessionUser;

        } else {
            $errors[] = "Gagal memperbarui profil.";
        }

        $stmt->close();
    }

    private function handleUploadAvatar(int $userId, array &$errors, ?string &$success): void
    {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = "Tidak ada file yang dipilih.";
            return;
        }

        $file = $_FILES['avatar'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Gagal mengunggah file.";
            return;
        }

        if ($file['size'] > 2 * 1024 * 1024) { // 2MB
            $errors[] = "Ukuran foto maksimal 2MB.";
            return;
        }

        $tmpPath = $file['tmp_name'];
        $mime    = mime_content_type($tmpPath);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

        if (!isset($allowed[$mime])) {
            $errors[] = "Format gambar harus JPG atau PNG.";
            return;
        }

        $ext        = $allowed[$mime];
        $newName    = 'avatar_' . $userId . '_' . time() . '.' . $ext;
        $uploadDir  = __DIR__ . '/../../public/uploads/avatars/';
        $uploadPath = $uploadDir . $newName;

        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        if (!move_uploaded_file($tmpPath, $uploadPath)) {
            $errors[] = "Gagal menyimpan file.";
            return;
        }

        // ambil avatar lama untuk dihapus
        $old = null;
        $stmt = $this->conn->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $old = $row['avatar'];
        }
        $stmt->close();

        // update DB
        $stmt = $this->conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->bind_param("si", $newName, $userId);
        if ($stmt->execute()) {
            $success = "Foto profil berhasil diperbarui.";

            // hapus file lama (kalau ada)
            if ($old && is_file($uploadDir . $old)) {
                @unlink($uploadDir . $old);
            }
        } else {
            $errors[] = "Gagal menyimpan foto profil.";
        }
        $stmt->close();
    }

    private function handleDeleteAccount(int $userId): void
    {
        // hapus data terkait (contoh: meal_plans)
        $this->conn->begin_transaction();

        try {
            // hapus meal_plans milik user
            $stm1 = $this->conn->prepare("DELETE FROM meal_plans WHERE user_id = ?");
            $stm1->bind_param("i", $userId);
            $stm1->execute();
            $stm1->close();

            // TODO: kalau ada tabel lain (favorites, dll) bisa ditambah di sini

            // hapus user
            $stmUser = $this->conn->prepare("DELETE FROM users WHERE id = ?");
            $stmUser->bind_param("i", $userId);
            $stmUser->execute();
            $stmUser->close();

            $this->conn->commit();

            // clear session
            Session::destroy();

            header("Location: /mealify/public/login.php");
            exit;
        } catch (Throwable $e) {
            $this->conn->rollback();
            // balik ke halaman dengan error
            Session::set('account_delete_error', 'Gagal menghapus akun. Coba lagi nanti.');
            header("Location: ../../public/mahasiswa/account.php");
            exit;
        }
    }
}
