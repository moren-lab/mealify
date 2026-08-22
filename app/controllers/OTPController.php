<?php
// app/controllers/OTPController.php
require_once __DIR__ . "/../models/OTP.php";
require_once __DIR__ . "/../helpers/Mailer.php";

class OTPController {
    private $db;
    private $otp;
    public function __construct($db) {
        $this->db = $db;
        $this->otp = new OTP($db);
    }

    public function resend($email) {
        // invalidate old
        $this->otp->invalidateAllByEmail($email);
        $code = random_int(100000, 999999);
        $this->otp->create($email, (string)$code, 5);
        $sent = Mailer::send($email, "Mealify - Resend Kode OTP", "Kode OTP baru: <b>{$code}</b>. Berlaku 5 menit.");
        return $sent;
    }
}
