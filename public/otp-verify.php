<?php
// public/otp-verify.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/AuthController.php";
require_once __DIR__ . "/../app/controllers/OTPController.php";
require_once __DIR__ . "/../app/helpers/Session.php";
require_once __DIR__ . "/../app/models/User.php";

Session::start();
$db = (new Database())->connect();

$auth = new AuthController($db);
$otpCtrl = new OTPController($db);
$userModel = new User($db);

$pendingEmail = Session::get('pending_email');
if (!$pendingEmail) {
    header("Location: register.php");
    exit;
}

$errors = [];
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // === VERIFIKASI OTP ===
    if (isset($_POST['verify'])) {

        $code = trim($_POST['otp'] ?? '');

        if (!$code) {
            $errors[] = "Masukkan kode OTP.";
        } else {
            $ok = $auth->verifyOTP($pendingEmail, $code);

            if ($ok) {
                Session::remove('pending_email');

                // Ambil user melalui model langsung — aman
                $user = $userModel->getByEmail($pendingEmail);

                Session::set('user', $user);

                header("Location: login.php");
                exit;
            } else {
                $errors[] = "OTP tidak valid atau sudah expired.";
            }
        }
    }

    // === RESEND OTP ===
    elseif (isset($_POST['resend'])) {
        $sent = $otpCtrl->resend($pendingEmail);
        $msg = $sent ? "OTP baru dikirim." : "Gagal mengirim OTP.";
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Verify OTP</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="auth-wrap">
    <div class="auth-left"><img src="assets/img/logo.jpg" alt="logo"></div>
    <div class="auth-right">
      <div class="card">
        <h1>Enter OTP</h1>
        <p class="muted">Masukkan kode OTP yang dikirim ke email <b><?= htmlspecialchars($pendingEmail) ?></b></p>

        <?php if ($errors): ?>
            <div class="alert"><?= implode("<br>", array_map('htmlspecialchars', $errors)) ?></div>
        <?php endif; ?>

        <?php if ($msg): ?>
            <div class="success"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post">
          <label>OTP</label>
          <input type="text" name="otp" placeholder="Enter OTP">
          <button class="btn" type="submit" name="verify">Verify</button>
        </form>

        <form method="post" style="margin-top:10px;">
          <button class="btn-link" type="submit" name="resend">Resend OTP</button>
          <p class="small"><a href="login.php">Back to Login</a></p>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
