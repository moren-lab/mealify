<?php
// public/resend-otp.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/OTPController.php";
require_once __DIR__ . "/../app/helpers/Session.php";
Session::start();
$db = (new Database())->connect();
$otpCtrl = new OTPController($db);

$email = Session::get('pending_email');
if(!$email) { echo json_encode(['ok'=>false,'msg'=>'No pending email']); exit; }
$sent = $otpCtrl->resend($email);
echo json_encode(['ok'=>$sent]);
