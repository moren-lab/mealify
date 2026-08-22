<?php
// app/controllers/ChangePasswordController.php

require_once __DIR__ . '/../helpers/Session.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/env.php';

class ChangePasswordController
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

        // Ambil info password & google_id terbaru dari DB
        $stmt = $this->conn->prepare(
            "SELECT password, google_id FROM users WHERE id = ?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res  = $stmt->get_result();
        $row  = $res->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $errors[] = "Data pengguna tidak ditemukan.";
            return compact('errors', 'success');
        }

        $storedHash = $row['password'];
        $googleId   = $row['google_id'];

        // Kalau user murni Google dan belum pernah set password lokal
        if (is_null($storedHash) && !empty($googleId)) {
            $errors[] =
                "Akun Anda terhubung dengan Google. " .
                "Password akun ini dikelola oleh Google dan tidak bisa diubah dari aplikasi.";
            return compact('errors', 'success');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $current = $_POST['current_password'] ?? '';
            $new     = $_POST['new_password'] ?? '';
            $confirm = $_POST['new_password_confirmation'] ?? '';

            // Validasi basic
            if ($current === '' || $new === '' || $confirm === '') {
                $errors[] = "Semua kolom wajib diisi.";
            }

            if (!$errors && !password_verify($current, $storedHash)) {
                $errors[] = "Password sekarang tidak sesuai.";
            }

            if (!$errors && strlen($new) < 6) {
                $errors[] = "Password baru minimal 6 karakter.";
            }

            if (!$errors && $new !== $confirm) {
                $errors[] = "Konfirmasi password baru tidak cocok.";
            }

            if (!$errors) {
                $newHash = password_hash($new, PASSWORD_DEFAULT);

                $stmt = $this->conn->prepare(
                    "UPDATE users SET password = ? WHERE id = ?"
                );
                $stmt->bind_param("si", $newHash, $userId);

                if ($stmt->execute()) {
                    $success = "Password berhasil diperbarui.";

                    // update juga di session
                    $sessionUser = $this->user;
                    $sessionUser['password'] = $newHash;
                    Session::set('user', $sessionUser);
                    $this->user = $sessionUser;
                } else {
                    $errors[] = "Gagal memperbarui password. Coba lagi nanti.";
                }
                $stmt->close();
            }
        }

        return compact('errors', 'success');
    }
}
