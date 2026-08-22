<?php
// public/forgot-password.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/PasswordController.php";

$db = (new Database())->connect();
$pc = new PasswordController($db);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $err = "Masukkan email.";
    } else {
        $result = $pc->sendResetLink($email);

        if ($result['ok']) {
            $msg = "Link reset password dikirim ke email.";
        } else {
            switch ($result['reason']) {
                case 'GOOGLE_ONLY':
                    $err = "Akun ini login menggunakan Google. "
                         . "Password tidak dapat di-reset dari aplikasi. "
                         . "Silakan atur keamanan melalui akun Google Anda.";
                    break;
                case 'NOT_FOUND':
                    $err = "Email tidak terdaftar.";
                    break;
                case 'MAIL_ERROR':
                default:
                    $err = "Gagal mengirim link reset password. Coba lagi nanti.";
                    break;
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-left"><img src="assets/img/logo.jpg" alt="logo"></div>
  <div class="auth-right">
    <div class="card">
      <h1>Forgot Password</h1>
      <p class="muted">Enter your email to receive reset link</p>

      <?php if($err): ?><div class="alert"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <?php if($msg): ?><div class="success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <form method="post">
        <label>Email</label>
        <input type="email" name="email">
        <button class="btn" type="submit">Send Reset Link</button>
      </form>

      <p class="small"><a href="login.php">Back to Login</a></p>
    </div>
  </div>
</div>
</body>
</html>
