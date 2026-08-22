<?php
// app/controllers/AuthController.php
require_once __DIR__ . "/../models/User.php";
require_once __DIR__ . "/../models/OTP.php";
require_once __DIR__ . "/../helpers/Mailer.php";

class AuthController {
    private $db;
    private $user;
    private $otp;

    public function __construct($db) {
        $this->db = $db;
        $this->user = new User($db);
        $this->otp = new OTP($db);
    }

    public function registerAndSendOTP($name, $email, $password) {
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password)) {
            return [
                'status' => 'error',
                'message' => 'Password minimal 8 karakter dan memiliki minimal 1 huruf kapital'
            ];
        }

        if($this->user->getByEmail($email)) 
            return ['status'=>'error','message'=>'EMAIL_USED'];

        $created = $this->user->register($name, $email, $password);
        if(!$created) 
            return ['status'=>'error','message'=>'DB_ERROR'];

        $this->otp->invalidateAllByEmail($email);

        $code = random_int(100000, 999999);
        $this->otp->create($email, (string)$code, 5);

        $sent = Mailer::send($email, "Mealify - Kode OTP", "Kode OTP kamu: <b>{$code}</b>. Berlaku 5 menit.");

        return ['status'=>'ok','message'=>'OTP_SENT','sent'=>$sent];
    }

    public function verifyOTP($email, $code) {
        $data = $this->otp->validate($email, $code);
        if(!$data) return false;
        $this->otp->markUsed($data['id']);
        $this->user->verifyEmail($email);
        return true;
    }

    public function login($email, $password) {
        $res = $this->user->loginByEmail($email, $password);

        if($res === "NOT_VERIFIED") 
            return ['status'=>'error','message'=>'NOT_VERIFIED'];

        if(!$res) 
            return ['status'=>'error','message'=>'INVALID_CREDENTIALS'];

        return ['status'=>'ok','user'=>$res]; // sekarang termasuk role
    }
}

// ============ HANDLER LOGOUT SEDERHANA ============
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    require_once __DIR__ . "/../helpers/Session.php";
    require_once __DIR__ . "/../helpers/env.php";

    Env::load();
    Session::start();
    Session::destroy(); // pastikan method ini ada di Session.php

    // karena login.php ada di public/, dan BASE_URL di .env = http://localhost/mealify/public
    $baseUrl = Env::get("BASE_URL", "http://localhost/mealify/public");
    header("Location: " . $baseUrl . "/login.php");
    exit;
}

