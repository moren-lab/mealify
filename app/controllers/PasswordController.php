<?php
// app/controllers/PasswordController.php
require_once __DIR__ . "/../models/ResetPassword.php";
require_once __DIR__ . "/../models/User.php";
require_once __DIR__ . "/../helpers/Mailer.php";
require_once __DIR__ . "/../helpers/env.php";

class PasswordController {
    private $db;
    private $rp;
    private $user;

    public function __construct($db) {
        $this->db = $db;
        $this->rp = new ResetPassword($db);
        $this->user = new User($db);
    }

    /**
     * Kirim link reset password ke email.
     * Return array:
     *  - ['ok' => true,  'reason' => 'OK']
     *  - ['ok' => false, 'reason' => 'NOT_FOUND' | 'GOOGLE_ONLY' | 'MAIL_ERROR']
     */
    public function sendResetLink($email) {
        $user = $this->user->getByEmail($email);
        if (!$user) {
            return ['ok' => false, 'reason' => 'NOT_FOUND'];
        }

        // 🚫 Blokir akun Google-only: google_id ada, password masih NULL
        if (is_null($user['password']) && !empty($user['google_id'])) {
            return ['ok' => false, 'reason' => 'GOOGLE_ONLY'];
        }

        $token = bin2hex(random_bytes(32));
        $this->rp->createToken($email, $token, 30);

        $baseUrl = Env::get("BASE_URL");
        $link = $baseUrl . "/reset-password.php?token=" . urlencode($token);

        $body = "Klik link berikut untuk reset password:<br>
                 <a href='{$link}'>{$link}</a><br><br>
                 Berlaku 30 menit.";

        $sent = Mailer::send($email, "Mealify - Reset Password", $body);

        if ($sent) {
            return ['ok' => true, 'reason' => 'OK'];
        }

        return ['ok' => false, 'reason' => 'MAIL_ERROR'];
    }

    public function validateToken($token) {
        return $this->rp->validateToken($token);
    }

    /**
     * Reset password berdasarkan token.
     * Tetap melarang reset untuk akun Google-only.
     */
    public function resetPassword($token, $newPassword) {
        $entry = $this->rp->validateToken($token);
        if (!$entry) return false;

        // Ambil user dari email token
        $user = $this->user->getByEmail($entry['email']);
        if (!$user) return false;

        // 🚫 Kalau akun Google-only, jangan izinkan reset password lokal
        if (is_null($user['password']) && !empty($user['google_id'])) {
            return false;
        }

        $sql = "UPDATE users SET password = ? WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt->bind_param("ss", $hash, $entry['email']);
        $ok = $stmt->execute();

        if ($ok) {
            $this->rp->markUsed($entry['id']);
        }

        return $ok;
    }
}
